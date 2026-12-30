<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SpotSaleResource;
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
    /**
     * List student gifts (from specimen stock) for the authenticated MR.
     */
    public function index(Request $request)
    {
        $gifts = SpotSale::with([
            'items.product',
            'customer.institution',
            'customer.courseClass',
        ])
            ->where('user_id', auth('sanctum')->id())
            ->where('is_gift', 1)
            ->when($request->filled('date'), fn($q) => $q->whereDate('created_at', $request->date))
            ->latest('id')
            ->paginate($request->per_page ?? 15);

        return SpotSaleResource::collection($gifts)->additional([
            'success' => true,
            'message' => 'Student gifts fetched successfully.',
        ]);
    }

    /**
     * Show a single student gift record.
     */
    public function show($id)
    {
        $gift = SpotSale::with([
            'items.product',
            'customer.institution',
            'customer.courseClass',
        ])
            ->where('user_id', auth('sanctum')->id())
            ->where('is_gift', 1)
            ->find($id);

        if (!$gift) {
            return response()->json([
                'success' => false,
                'message' => 'Student gift not found.',
            ], 404);
        }

        return new SpotSaleResource($gift);
    }

    /**
     * Store a student book gift (deducts MR specimen_stock, total = 0).
     */
    public function store(Request $request)
    {
        // Support items[] or parallel product_id[] & quantity[]
        if (!$request->has('product_id') && $request->has('items') && is_array($request->input('items'))) {
            $pids = [];
            $qtys = [];
            foreach ($request->input('items') as $item) {
                if (isset($item['product_id']) && isset($item['quantity'])) {
                    $pids[] = $item['product_id'];
                    $qtys[] = $item['quantity'];
                }
            }
            $request->merge([
                'product_id' => $pids,
                'quantity'   => $qtys,
            ]);
        }

        // Field aliases
        if (!$request->filled('name')) {
            $resolvedName = $request->input('student_name') ?? $request->input('customer_name');
            if ($resolvedName) {
                $request->merge(['name' => $resolvedName]);
            }
        }
        if (!$request->filled('phone')) {
            $resolvedPhone = $request->input('student_phone') ?? $request->input('customer_phone');
            if ($resolvedPhone) {
                $request->merge(['phone' => $resolvedPhone]);
            }
        }
        if (!$request->filled('course_class_id') && $request->filled('student_course_class_id')) {
            $request->merge(['course_class_id' => $request->input('student_course_class_id')]);
        }
        if (!$request->filled('institution_id') && $request->filled('student_institution_id')) {
            $request->merge(['institution_id' => $request->input('student_institution_id')]);
        }
        if (!$request->filled('address') && $request->filled('student_address')) {
            $request->merge(['address' => $request->input('student_address')]);
        }

        $data = $request->validate([
            'items'           => ['nullable', 'array'],
            'product_id'      => ['required', 'array', 'min:1'],
            'product_id.*'    => ['required', 'integer', 'exists:products,id'],
            'quantity'        => ['required', 'array', 'min:1'],
            'quantity.*'      => ['required', 'integer', 'min:1'],
            'name'            => ['required', 'string', 'max:255'],
            'phone'           => ['nullable', 'string', 'max:50'],
            'address'         => ['nullable', 'string', 'max:255'],
            'institution_id'  => ['nullable'],
            'course_class_id' => ['required', 'integer', 'exists:course_class,id'],
            'note'            => ['nullable', 'string', 'max:255'],
        ]);

        if (count($data['product_id']) !== count($data['quantity'])) {
            return response()->json([
                'success' => false,
                'message' => 'Product and quantity counts must match.',
            ], 422);
        }

        $userId = auth('sanctum')->id();

        $institutionId = null;
        $rawInstitution = $data['institution_id'] ?? null;
        if (!empty($rawInstitution)) {
            if (is_numeric($rawInstitution)) {
                $institutionId = (int) $rawInstitution;
            } else {
                $instName = trim((string) $rawInstitution);
                if ($instName !== '') {
                    $mr = MarketingRepresentative::where('user_id', $userId)->first();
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

        $mergedItems = [];
        foreach ($data['product_id'] as $index => $pid) {
            $pid = (int) $pid;
            $qty = (int) $data['quantity'][$index];
            $mergedItems[$pid] = ($mergedItems[$pid] ?? 0) + $qty;
        }

        $products = Product::whereIn('id', array_keys($mergedItems))->get()->keyBy('id');

        foreach ($mergedItems as $productId => $quantity) {
            $product = $products->get($productId);
            if (!$product) {
                return response()->json([
                    'success' => false,
                    'message' => "Product #{$productId} not found.",
                ], 422);
            }

            $stockRecord = CurrentStock::where('user_id', $userId)
                ->where('product_id', $productId)
                ->first();
            $availableStock = $stockRecord ? (int) $stockRecord->specimen_stock : 0;

            if ($availableStock < $quantity) {
                return response()->json([
                    'success' => false,
                    'message' => "Insufficient specimen stock for '{$product->name}'. Available in hand: {$availableStock}, requested: {$quantity}.",
                    'errors'  => [
                        'quantity' => ["Insufficient specimen stock for '{$product->name}' (Available: {$availableStock})."],
                    ],
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            $customer = SpotSaleCustomer::create([
                'user_id'         => $userId,
                'customer_type'   => 'student',
                'name'            => trim((string) $data['name']),
                'phone'           => $data['phone'] ?? null,
                'institution_id'  => $institutionId,
                'course_class_id' => (int) $data['course_class_id'],
                'address'         => $data['address'] ?? null,
            ]);

            $gift = SpotSale::create([
                'user_id'     => $userId,
                'customer_id' => $customer->id,
                'subtotal'    => 0,
                'discount'    => 0,
                'total'       => 0,
                'is_gift'     => true,
                'status'      => 'approved',
                'note'        => $data['note'] ?? null,
            ]);

            foreach ($mergedItems as $productId => $quantity) {
                SpotSaleItem::create([
                    'spot_sale_id' => $gift->id,
                    'product_id'   => $productId,
                    'quantity'     => $quantity,
                    'price'        => 0,
                    'total'        => 0,
                ]);

                $stock = CurrentStock::where('user_id', $userId)
                    ->where('product_id', $productId)
                    ->lockForUpdate()
                    ->first();

                if ($stock) {
                    $stock->decrement('specimen_stock', $quantity);
                    $stock->current_stock = (int) $stock->specimen_stock + (int) $stock->sale_stock;
                    $stock->save();
                }

                StockLedger::create([
                    'ref_type'   => 'SpotSaleGift',
                    'ref_id'     => $gift->id,
                    'product_id' => $productId,
                    'stock_type' => 'specimen',
                    'quantity'   => $quantity,
                    'direction'  => 'OUT',
                    'note'       => 'Student Gift #' . $gift->id . ($gift->note ? ': ' . $gift->note : ''),
                ]);
            }

            DB::commit();

            $gift->load([
                'items.product',
                'customer.institution',
                'customer.courseClass',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Student gift recorded successfully.',
                'data'    => new SpotSaleResource($gift),
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Student gift creation failed.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
