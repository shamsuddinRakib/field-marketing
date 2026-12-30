<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\backend\CourseClass;
use App\Models\backend\CurrentStock;
use App\Models\backend\Institution;
use App\Models\backend\MarketingRepresentative;
use App\Models\backend\Product;
use App\Models\backend\SpotSale;
use App\Models\backend\SpotSaleCustomer;
use App\Models\backend\SpotSaleItem;
use App\Models\backend\StockLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentGiftController extends Controller
{
    public function index()
    {
        return view('backend.modules.student_gifts.index');
    }

    public function listAjax(Request $request)
    {
        $draw      = (int) $request->input('draw');
        $start     = (int) $request->input('start', 0);
        $length    = (int) $request->input('length', 10);
        $orderDir  = strtolower($request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $searchVal = trim($request->input('search.value', ''));

        $base = SpotSale::query()
            ->select(['id', 'user_id', 'total', 'student_id', 'customer_id', 'status', 'note', 'is_gift', 'created_at'])
            ->where('is_gift', 1)
            ->with([
                'user:id,name',
                'customer.institution:id,institution_name',
                'customer.courseClass:id,name',
                'items.product:id,name',
            ])
            ->withSum('items as items_qty', 'quantity');

        $total = (clone $base)->count();

        if ($searchVal !== '') {
            $base->where(function ($q) use ($searchVal) {
                $q->where('note', 'like', "%{$searchVal}%")
                    ->orWhere('id', $searchVal)
                    ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$searchVal}%"))
                    ->orWhereHas('customer', function ($c) use ($searchVal) {
                        $c->where('name', 'like', "%{$searchVal}%")
                            ->orWhere('phone', 'like', "%{$searchVal}%");
                    });
            });
        }

        $filtered = (clone $base)->count();

        $rows = $base->orderBy('id', $orderDir)
            ->skip($start)
            ->take($length)
            ->get();

        $data = [];
        foreach ($rows as $b) {
            $studentName = e($b->customerName());
            $phone       = $b->customerPhone();
            $cls         = $b->customer?->courseClass?->name;
            $inst        = $b->customer?->institution?->institution_name;

            $studentCol = '<strong>' . $studentName . '</strong>';
            if ($phone && $phone !== '—') {
                $studentCol .= '<br><small class="text-muted"><i class="ri-phone-line"></i> ' . e($phone) . '</small>';
            }

            $metaParts = array_filter([
                $cls ? '<span class="badge bg-info-50 text-info-600 text-xs px-6 py-2 radius-4">' . e($cls) . '</span>' : null,
                $inst ? '<span class="text-xs text-muted">' . e($inst) . '</span>' : null,
            ]);
            $classInstCol = !empty($metaParts) ? implode('<br>', $metaParts) : '—';

            $qty = (int) ($b->items_qty ?? $b->items->sum('quantity'));
            $giftBadge = '<span class="bg-info-focus text-info-600 border border-info-main px-10 py-4 radius-4 fw-medium text-xs d-inline-block">Specimen Gift</span>';

            $actions = '<div class="d-inline-flex align-items-center gap-1">'
                . '<a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-info-focus text-info-main AjaxModal" '
                . 'data-ajax-modal="' . route('student-gifts.show', $b->id) . '" data-size="lg" title="View Details">'
                . '<iconify-icon icon="mdi:eye"></iconify-icon></a>'
                . '</div>';

            $data[] = [
                $b->id,
                '<strong>' . e(optional($b->user)->name ?? ('#' . $b->user_id)) . '</strong>',
                $studentCol,
                $classInstCol,
                number_format($qty),
                $giftBadge,
                e($b->note ?: '—'),
                $b->created_at?->format('d M, Y') ?? '—',
                $actions,
            ];
        }

        return response()->json([
            'draw'                 => $draw,
            'iTotalRecords'        => $total,
            'iTotalDisplayRecords' => $filtered,
            'aaData'               => $data,
        ]);
    }

    public function create()
    {
        $classes = CourseClass::where('is_active', 1)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('backend.modules.student_gifts.create', compact('classes'));
    }

    public function store(Request $req)
    {
        $data = $req->validate([
            'user_id'         => ['required', 'integer', 'exists:users,id'],
            'student_name'    => ['required', 'string', 'max:255'],
            'student_phone'   => ['nullable', 'string', 'max:50'],
            'course_class_id' => ['required', 'integer', 'exists:course_class,id'],
            'institution_id'  => ['nullable'],
            'address'         => ['nullable', 'string', 'max:255'],
            'note'            => ['nullable', 'string', 'max:255'],
            'items'           => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity'   => ['required', 'integer', 'min:1'],
        ]);

        $institutionId = null;
        if (!empty($data['institution_id'])) {
            if (is_numeric($data['institution_id'])) {
                $institutionId = (int) $data['institution_id'];
            } else {
                $instName = trim((string) $data['institution_id']);
                if ($instName !== '') {
                    $mr = MarketingRepresentative::where('user_id', $data['user_id'])->first();
                    $inst = Institution::firstOrCreate(
                        ['institution_name' => $instName],
                        [
                            'upazila_id'  => $mr?->upazila_id,
                            'district_id' => $mr?->district_id,
                            'division_id' => $mr?->division_id,
                            'status'      => 1,
                        ]
                    );
                    $institutionId = $inst->id;
                }
            }
        }

        // Merge duplicate product rows
        $mergedItems = [];
        foreach ($data['items'] as $item) {
            $pid = (int) $item['product_id'];
            $qty = (int) $item['quantity'];
            $mergedItems[$pid] = ($mergedItems[$pid] ?? 0) + $qty;
        }

        $products = Product::whereIn('id', array_keys($mergedItems))->get()->keyBy('id');
        if ($products->count() !== count($mergedItems)) {
            return response()->json(['ok' => false, 'msg' => 'Invalid product selected'], 422);
        }

        DB::beginTransaction();
        try {
            $customer = SpotSaleCustomer::create([
                'user_id'         => $data['user_id'],
                'customer_type'   => 'student',
                'name'            => trim($data['student_name']),
                'phone'           => $data['student_phone'] ?? null,
                'institution_id'  => $institutionId,
                'course_class_id' => (int) $data['course_class_id'],
                'address'         => $data['address'] ?? null,
            ]);

            $gift = SpotSale::create([
                'user_id'     => $data['user_id'],
                'customer_id' => $customer->id,
                'subtotal'    => 0,
                'discount'    => 0,
                'total'       => 0,
                'is_gift'     => true,
                'status'      => 'approved',
                'note'        => $data['note'] ?? null,
            ]);

            foreach ($mergedItems as $productId => $qty) {
                $stock = CurrentStock::where('user_id', $data['user_id'])
                    ->where('product_id', $productId)
                    ->lockForUpdate()
                    ->first();

                $available = $stock ? (int) $stock->specimen_stock : 0;
                if ($available < $qty) {
                    $pName = $products->get($productId)?->name ?? ('Product #' . $productId);
                    throw new \Exception("Insufficient specimen stock for {$pName} (Available: {$available}, Requested: {$qty})");
                }

                SpotSaleItem::create([
                    'spot_sale_id' => $gift->id,
                    'product_id'   => $productId,
                    'price'        => 0,
                    'quantity'     => $qty,
                    'total'        => 0,
                ]);

                $stock->decrement('specimen_stock', $qty);
                $stock->current_stock = (int) $stock->specimen_stock + (int) $stock->sale_stock;
                $stock->save();

                StockLedger::create([
                    'ref_type'   => 'SpotSaleGift',
                    'ref_id'     => $gift->id,
                    'product_id' => $productId,
                    'stock_type' => 'specimen',
                    'quantity'   => $qty,
                    'direction'  => 'OUT',
                    'note'       => 'Student Gift #' . $gift->id . ($gift->note ? ': ' . $gift->note : ''),
                ]);
            }

            DB::commit();

            return response()->json([
                'ok'       => true,
                'msg'      => 'Student gift saved successfully',
                'data'     => ['id' => $gift->id],
                'redirect' => route('student-gifts.index'),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json(['ok' => false, 'msg' => $e->getMessage()], 422);
        }
    }

    public function show(SpotSale $studentGift)
    {
        if (!$studentGift->is_gift) {
            abort(404);
        }

        $studentGift->load([
            'items.product:id,name,price',
            'user:id,name',
            'customer.institution:id,institution_name',
            'customer.courseClass:id,name',
        ]);

        return view('backend.modules.student_gifts.show', compact('studentGift'));
    }
}
