<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\backend\BookRequest;
use App\Models\backend\MarketingRepresentative;
use App\Models\backend\ProductDistribution;
use App\Models\backend\ProductDistributionItem;
use App\Models\backend\Upazila;
use App\Services\BookRequestAvailabilityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BookRequestController extends Controller
{
    public function index()
    {
        return view('backend.modules.book_requests.index');
    }

    public function create()
    {
        $userRep = auth()->user()?->representative
            ?? MarketingRepresentative::where('user_id', auth()->id())->first();

        $repDefaults = $userRep ? $this->resolveMrDefaults($userRep) : null;

        return view('backend.modules.book_requests.create', compact('userRep', 'repDefaults'));
    }

    public function createModal()
    {
        return view('backend.modules.book_requests.modal.create_modal');
    }

    public function edit(BookRequest $bookRequest)
    {
        if ($bookRequest->status === 'received') {
            return redirect()->route('book-request.book-requests.index')
                ->with('error', 'Received book requests cannot be edited.');
        }

        $bookRequest->load(['representative.user', 'upazila', 'district', 'division']);
        $bookRequests = $bookRequest->request_group_id
            ? BookRequest::with([
                'items.product:id,name,category_id,subcategory_id,thumbnail_image',
                'items.product.category:id,name',
                'items.product.subcategory:id,name'
            ])->where('request_group_id', $bookRequest->request_group_id)->get()
                ->flatMap(fn (BookRequest $request) => $request->items)->values()
            : $bookRequest->items()->with([
                'product:id,name,category_id,subcategory_id,thumbnail_image',
                'product.category:id,name',
                'product.subcategory:id,name'
            ])->get();

        return view('backend.modules.book_requests.edit', compact('bookRequest', 'bookRequests'));
    }

    public function editModal(BookRequest $bookRequest)
    {
        if ($bookRequest->status === 'received') {
            return response()->json(['ok' => false, 'msg' => 'Received book requests cannot be edited.'], 422);
        }

        $bookRequest->load(['representative.user', 'upazila', 'district', 'division']);
        $bookRequests = $bookRequest->request_group_id
            ? BookRequest::with([
                'items.product:id,name,category_id,subcategory_id,thumbnail_image',
                'items.product.category:id,name',
                'items.product.subcategory:id,name'
            ])->where('request_group_id', $bookRequest->request_group_id)->get()
                ->flatMap(fn (BookRequest $request) => $request->items)->values()
            : $bookRequest->items()->with([
                'product:id,name,category_id,subcategory_id,thumbnail_image',
                'product.category:id,name',
                'product.subcategory:id,name'
            ])->get();

        return view('backend.modules.book_requests.modal.edit_modal', compact('bookRequest', 'bookRequests'));
    }

    public function show(BookRequest $bookRequest)
    {
        $bookRequest->load(['representative.user', 'upazila', 'district', 'division']);
        $bookRequests = $bookRequest->request_group_id
            ? BookRequest::with('items.product')->where('request_group_id', $bookRequest->request_group_id)->orderBy('id')->get()
                ->flatMap(fn (BookRequest $request) => $request->items)->values()
            : $bookRequest->items()->with('product')->get();

        return view('backend.modules.book_requests.show', compact('bookRequest', 'bookRequests'));
    }

    public function listAjax(Request $request)
    {
        $columns = ['id', 'representative_name', 'request_type', 'product_name', 'quantity', 'note', 'request_date', 'status'];
        $sortable = [
            'id' => 'book_requests.id',
            'representative_name' => 'us.name',
            'request_type' => 'book_requests.request_type',
            'product_name' => 'book_requests.product_name',
            'quantity' => 'book_requests.quantity',
            'note' => 'book_requests.note',
            'request_date' => 'book_requests.request_date',
            'status' => 'book_requests.status',
        ];

        $draw = (int) $request->input('draw');
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);
        $orderIndex = (int) $request->input('order.0.column', 0);
        $orderDirection = strtolower($request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $search = trim($request->input('search.value', ''));

        $groupedRequests = DB::table('book_requests as br')
            ->leftJoin('book_request_items as bri', function ($join) {
                $join->on('bri.book_request_id', '=', 'br.id')
                    ->whereNull('bri.deleted_at');
            })
            ->leftJoin('products as p', 'p.id', '=', 'bri.product_id')
            ->selectRaw("
                COALESCE(br.request_group_id, CONCAT('legacy-', br.id)) as group_key,
                MIN(br.id) as id,
                COALESCE(MAX(br.request_type), 'specimen') as request_type,
                GROUP_CONCAT(CONCAT(COALESCE(p.name, CONCAT('#', bri.product_id)), ' (', bri.quantity, ')') ORDER BY bri.id SEPARATOR '|||') as product_name,
                COALESCE(SUM(bri.quantity), 0) as quantity,
                MAX(br.marketing_representative_id) as marketing_representative_id,
                MAX(br.phone) as phone,
                MAX(br.upazila_id) as upazila_id,
                MAX(br.district_id) as district_id,
                MAX(br.division_id) as division_id,
                MAX(br.courier_service) as courier_service,
                MAX(br.note) as note,
                MAX(br.request_date) as request_date,
                MAX(br.status) as status,
                MAX(br.received_at) as received_at
            ")
            ->selectRaw('COUNT(bri.id) as product_count')
            ->groupByRaw("COALESCE(br.request_group_id, CONCAT('legacy-', br.id))");

        $query = DB::query()
            ->fromSub($groupedRequests, 'book_requests')
            ->leftJoin('marketing_representatives as mr', 'mr.id', '=', 'book_requests.marketing_representative_id')
            ->leftJoin('users as us', 'us.id', '=', 'mr.user_id')
            ->leftJoin('upazilas as upz', 'upz.id', '=', 'book_requests.upazila_id')
            ->leftJoin('districts as dist', 'dist.district_id', '=', 'book_requests.district_id')
            ->select(
                'book_requests.*',
                'us.name as representative_name',
                'mr.employee_id as representative_employee_id',
                'upz.upazila_name as upazila_name',
                'dist.district_name as district_name'
            );

        $total = (clone $query)->count('book_requests.id');

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('us.name', 'like', "%{$search}%")
                    ->orWhere('mr.employee_id', 'like', "%{$search}%")
                    ->orWhere('book_requests.phone', 'like', "%{$search}%")
                    ->orWhere('book_requests.courier_service', 'like', "%{$search}%")
                    ->orWhere('upz.upazila_name', 'like', "%{$search}%")
                    ->orWhere('dist.district_name', 'like', "%{$search}%")
                    ->orWhere('book_requests.request_type', 'like', "%{$search}%")
                    ->orWhere('book_requests.product_name', 'like', "%{$search}%")
                    ->orWhere('book_requests.note', 'like', "%{$search}%")
                    ->orWhere('book_requests.status', 'like', "%{$search}%")
                    ->orWhere('book_requests.request_date', 'like', "%{$search}%")
                    ->orWhere('book_requests.quantity', 'like', "%{$search}%");
            });
        }

        $filtered = (clone $query)->count('book_requests.id');

        $orderColumn = $columns[$orderIndex] ?? 'id';
        $query->orderBy($sortable[$orderColumn] ?? 'book_requests.id', $orderDirection);

        $data = $query->skip($start)->take($length)->get()->map(function ($bookRequest) {
            $status = match ($bookRequest->status) {
                'received' => '<span class="badge bg-success-focus text-success-600 border border-success-main px-12 py-4 radius-4 fw-medium text-sm d-inline-flex align-items-center gap-1"><iconify-icon icon="solar:check-circle-bold"></iconify-icon> Received</span>'
                    . ($bookRequest->received_at ? '<div class="text-muted small mt-1" style="font-size:11px;">' . \Illuminate\Support\Carbon::parse($bookRequest->received_at)->format('d M, h:i A') . '</div>' : ''),
                'approved' => '<span class="badge bg-primary-focus text-primary-600 border border-primary-main px-12 py-4 radius-4 fw-medium text-sm" title="Dispatched / In Transit">Dispatched</span>',
                'rejected' => '<span class="badge bg-danger-focus text-danger-600 border border-danger-main px-12 py-4 radius-4 fw-medium text-sm">Rejected</span>',
                default => '<span class="badge bg-warning-focus text-warning-600 border border-warning-main px-12 py-4 radius-4 fw-medium text-sm">Pending</span>',
            };

            $showUrl = route('book-request.book-requests.show', $bookRequest->id);
            $editUrl = route('book-request.book-requests.edit', $bookRequest->id);
            $deleteUrl = route('book-request.book-requests.destroy', $bookRequest->id);
            $distributeUrl = route('book-request.book-requests.distribute', $bookRequest->id);

            $distributeBtn = $bookRequest->status === 'pending'
                ? '<a href="#" data-url="' . $distributeUrl . '" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-primary-focus text-primary-main btn-book-request-distribute" title="Distribute & Deliver Books"><iconify-icon icon="solar:box-delivery-bold"></iconify-icon></a>'
                : '';

            $editBtn = $bookRequest->status !== 'received'
                ? '<a href="' . $editUrl . '" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-success-focus text-success-main" title="Edit"><iconify-icon icon="lucide:edit"></iconify-icon></a>'
                : '';

            $actions = '<div class="d-inline-flex align-items-center justify-content-end gap-1 w-100">'
                . $distributeBtn
                . '<a href="#" data-ajax-modal="' . $showUrl . '" data-size="lg" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-info-focus text-info-main AjaxModal" title="View"><iconify-icon icon="lucide:eye"></iconify-icon></a>'
                . $editBtn
                . '<a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-danger-focus text-danger-main btn-book-request-delete" data-url="' . $deleteUrl . '" title="Delete"><iconify-icon icon="mdi:delete"></iconify-icon></a>'
                . '</div>';

            $productNames = array_filter(explode('|||', (string) $bookRequest->product_name));
            $visibleProductNames = array_slice($productNames, 0, 5);
            $moreProductCount = max(0, (int) $bookRequest->product_count - count($visibleProductNames));
            $productNameDisplay = implode(', ', $visibleProductNames);
            if ($moreProductCount > 0) {
                $productNameDisplay .= ' +' . $moreProductCount . ' more';
            }

            $typeBadge = ($bookRequest->request_type ?? 'specimen') === 'sale'
                ? '<span class="badge bg-success-focus text-success-main border border-success px-12 py-4 radius-4">Sale Copy</span>'
                : '<span class="badge bg-info-focus text-info-main border border-info px-12 py-4 radius-4">Specimen Copy</span>';

            $repSubParts = array_filter([
                $bookRequest->phone ?: null,
                implode(', ', array_filter([$bookRequest->upazila_name ?? null, $bookRequest->district_name ?? null])),
            ]);
            $repCell = '<div class="fw-semibold">' . e($bookRequest->representative_name ?: '-') . '</div>';
            if (!empty($repSubParts)) {
                $repCell .= '<div class="text-xs text-secondary-light">' . e(implode(' • ', $repSubParts)) . '</div>';
            }
            if (!empty($bookRequest->courier_service)) {
                $repCell .= '<div class="text-xs text-primary-600">Courier: ' . e($bookRequest->courier_service) . '</div>';
            }

            return [
                (int) $bookRequest->id,
                $repCell,
                $typeBadge,
                e($productNameDisplay ?: '-'),
                (int) $bookRequest->quantity,
                e($bookRequest->note ?: '-'),
                $bookRequest->request_date
                    ? \Illuminate\Support\Carbon::parse($bookRequest->request_date)->format('d M, Y')
                    : '-',
                $status,
                $actions,
            ];
        })->values();

        return response()->json([
            'draw' => $draw,
            'iTotalRecords' => $total,
            'iTotalDisplayRecords' => $filtered,
            'aaData' => $data,
        ]);
    }

    public function store(Request $request)
    {
        if (!$request->has('product_items') && $request->has('items')) {
            $request->merge(['product_items' => $request->input('items')]);
        }

        [$data, $products] = $this->validated($request);
        $data['status'] = 'pending';
        $data['quantity'] = (int) collect($products)->sum('quantity');
        $groupId = (string) Str::uuid();

        $bookRequest = DB::transaction(function () use ($data, $products, $groupId) {
            $bookRequest = BookRequest::create(array_merge($data, ['request_group_id' => $groupId]));
            $bookRequest->items()->createMany($products);

            return $bookRequest;
        });

        return response()->json([
            'ok' => true,
            'id' => $bookRequest?->id,
            'msg' => 'Book request created.',
            'redirect' => route('book-request.book-requests.index'),
        ]);
    }

    public function update(Request $request, BookRequest $bookRequest)
    {
        if ($bookRequest->status === 'received') {
            return response()->json([
                'ok'  => false,
                'msg' => 'Received book requests cannot be edited.',
            ], 422);
        }

        if (!$request->has('product_items') && $request->has('items')) {
            $request->merge(['product_items' => $request->input('items')]);
        }

        [$data, $products] = $this->validated(
            $request,
            $bookRequest->request_group_id,
            $bookRequest->request_group_id ? null : (int) $bookRequest->id
        );
        if ($bookRequest->status !== 'pending') {
            $data['status'] = $bookRequest->status;
        } else {
            $canReject = auth()->user()?->isSuper() && ($data['status'] ?? 'pending') === 'rejected';
            $data['status'] = $canReject ? 'rejected' : 'pending';
        }
        $data['quantity'] = (int) collect($products)->sum('quantity');
        $groupId = $bookRequest->request_group_id ?: (string) Str::uuid();

        DB::transaction(function () use ($bookRequest, $data, $products, $groupId) {
            $existingRequests = $bookRequest->request_group_id
                ? BookRequest::with('items')->where('request_group_id', $groupId)->get()
                : collect([$bookRequest->load('items')]);
            $anchorRequest = $existingRequests->first() ?? $bookRequest;
            $existingItems = $existingRequests->flatMap(fn (BookRequest $request) => $request->items)->keyBy('product_id');
            $requestedProductIds = collect($products)->pluck('product_id')->map(fn ($id) => (int) $id);

            foreach ($existingRequests as $existingRequest) {
                $existingRequest->update(array_merge($data, ['request_group_id' => $groupId]));
            }

            foreach ($products as $product) {
                $existingItem = $existingItems->get((int) $product['product_id']);
                if ($existingItem) {
                    $existingItem->update(['quantity' => $product['quantity']]);
                } else {
                    $anchorRequest->items()->create($product);
                }
            }

            $existingItems->each(function ($item, $productId) use ($requestedProductIds): void {
                if (! $requestedProductIds->contains((int) $productId)) {
                    $item->delete();
                }
            });
        });

        return response()->json([
            'ok' => true,
            'msg' => 'Book request updated.',
            'redirect' => route('book-request.book-requests.index'),
        ]);
    }

    public function distribute(Request $request, BookRequest $bookRequest)
    {
        if ($bookRequest->status !== 'pending') {
            return response()->json([
                'ok'  => false,
                'msg' => 'Only pending book requests can be distributed.',
            ], 422);
        }

        $bookRequest->load(['representative', 'items']);
        $repUserId = $bookRequest->representative?->user_id;

        if (!$repUserId) {
            return response()->json([
                'ok'  => false,
                'msg' => 'Representative user account not found.',
            ], 422);
        }

        $sourceRequests = $bookRequest->request_group_id
            ? BookRequest::with('items')->where('request_group_id', $bookRequest->request_group_id)->get()
            : collect([$bookRequest]);

        $mergedItems = [];
        foreach ($sourceRequests as $reqRow) {
            foreach ($reqRow->items as $item) {
                $pid = (int) $item->product_id;
                $mergedItems[$pid] = ($mergedItems[$pid] ?? 0) + (int) $item->quantity;
            }
            if ($reqRow->items->isEmpty() && $reqRow->product_id && $reqRow->quantity) {
                $pid = (int) $reqRow->product_id;
                $mergedItems[$pid] = ($mergedItems[$pid] ?? 0) + (int) $reqRow->quantity;
            }
        }

        if (empty($mergedItems)) {
            return response()->json([
                'ok'  => false,
                'msg' => 'No requested products found to distribute.',
            ], 422);
        }

        $distType = in_array($bookRequest->request_type, ['specimen', 'sale'], true)
            ? $bookRequest->request_type
            : 'specimen';

        $distribution = DB::transaction(function () use ($bookRequest, $repUserId, $mergedItems, $distType) {
            $distribution = ProductDistribution::create([
                'user_id'           => $repUserId,
                'product_id'        => array_key_first($mergedItems),
                'quantity'          => array_sum($mergedItems),
                'distribution_type' => $distType,
                'note'              => 'Distribution for Request #' . $bookRequest->id . ($bookRequest->note ? ' - ' . $bookRequest->note : ''),
                'status'            => 'delivered',
            ]);

            foreach ($mergedItems as $productId => $qty) {
                ProductDistributionItem::create([
                    'product_distribution_id' => $distribution->id,
                    'product_id'              => $productId,
                    'quantity'                => $qty,
                ]);
            }

            $distribution->load('items');
            app(ProductDistributionController::class)->creditDistributionStock($distribution);

            if ($bookRequest->request_group_id) {
                BookRequest::where('request_group_id', $bookRequest->request_group_id)->update([
                    'product_distribution_id' => $distribution->id,
                    'status'                  => 'approved',
                ]);
            } else {
                $bookRequest->update([
                    'product_distribution_id' => $distribution->id,
                    'status'                  => 'approved',
                ]);
            }

            return $distribution;
        });

        $mrUserId = $bookRequest->marketingRepresentative?->user_id;
        if ($mrUserId) {
            \App\Services\NotificationService::notifyMr(
                (int) $mrUserId,
                'Book Request Distributed',
                'Your book request #' . $bookRequest->id . ' has been distributed and is ready for receipt confirmation.',
                'book_request',
                (int) $bookRequest->id
            );
        }

        return response()->json([
            'ok'              => true,
            'msg'             => 'Books distributed & delivered successfully.',
            'distribution_id' => $distribution->id,
        ]);
    }

    public function reject(Request $request, BookRequest $bookRequest)
    {
        if ($bookRequest->status !== 'pending') {
            return response()->json([
                'ok'  => false,
                'msg' => 'Only pending book requests can be cancelled.',
            ], 422);
        }

        DB::transaction(function () use ($bookRequest) {
            if ($bookRequest->request_group_id) {
                BookRequest::where('request_group_id', $bookRequest->request_group_id)
                    ->where('status', 'pending')
                    ->update(['status' => 'rejected']);
            } else {
                $bookRequest->update(['status' => 'rejected']);
            }
        });

        $mrUserId = $bookRequest->marketingRepresentative?->user_id;
        if ($mrUserId) {
            \App\Services\NotificationService::notifyMr(
                (int) $mrUserId,
                'Book Request Cancelled',
                'Your book request #' . $bookRequest->id . ' has been cancelled by admin.',
                'book_request',
                (int) $bookRequest->id,
                null,
                'important'
            );
        }

        return response()->json([
            'ok'  => true,
            'msg' => 'Book request cancelled.',
        ]);
    }

    public function destroy(BookRequest $bookRequest)
    {
        if ($bookRequest->request_group_id) {
            BookRequest::where('request_group_id', $bookRequest->request_group_id)
                ->get()
                ->each(function (BookRequest $request) {
                    $request->items()->delete();
                    $request->delete();
                });
        } else {
            $bookRequest->items()->delete();
            $bookRequest->delete();
        }

        return response()->json(['ok' => true, 'msg' => 'Book request deleted.']);
    }

    public function representativesSelect2(Request $request)
    {
        $term = trim($request->input('q', ''));

        $representatives = MarketingRepresentative::with([
            'user:id,name,phone',
            'upazila.upazila_district.district_division',
            'district.district_division',
            'division',
            'territories.upazila.upazila_district.district_division',
            'territories.district.district_division',
            'territories.division',
        ])
            ->where('status', 1)
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($builder) use ($term) {
                    $builder->where('employee_id', 'like', "%{$term}%")
                        ->orWhereHas('user', fn($q) => $q->where('name', 'like', "%{$term}%"));
                });
            })
            ->orderBy('id', 'desc')
            ->limit(30)
            ->get();

        return response()->json([
            'results' => $representatives->map(function ($representative) {
                $defaults = $this->resolveMrDefaults($representative);
                return array_merge([
                    'id'   => $representative->id,
                    'text' => trim($representative->user?->name ?: ($representative->employee_id ?: '#' . $representative->id)),
                ], $defaults);
            })->values(),
        ]);
    }

    public function upazilasSelect2(Request $request)
    {
        $term  = trim((string) $request->input('q', ''));
        $repId = $request->filled('marketing_representative_id') ? (int) $request->input('marketing_representative_id') : null;

        if (!$repId) {
            return response()->json(['results' => []]);
        }

        $rep = MarketingRepresentative::with('territories')->find($repId);
        if (!$rep) {
            return response()->json(['results' => []]);
        }

        $upazilaIds = $this->resolveMrAssignedUpazilaIds($rep);
        if (empty($upazilaIds)) {
            return response()->json(['results' => []]);
        }

        $query = Upazila::query()
            ->with('upazila_district.district_division')
            ->whereIn('id', $upazilaIds);

        if ($term !== '') {
            $query->where(function ($q) use ($term) {
                $q->where('upazila_name', 'like', "%{$term}%")
                    ->orWhere('upazila_bn_name', 'like', "%{$term}%");
            });
        }

        $upazilas = $query->orderBy('upazila_name')->limit(50)->get();

        return response()->json([
            'results' => $upazilas->map(function ($u) {
                $dist = $u->upazila_district;
                $div  = $dist?->district_division;
                return [
                    'id'            => $u->id,
                    'text'          => $u->upazila_name . ($dist ? " ({$dist->district_name})" : ''),
                    'upazila_id'    => $u->id,
                    'upazila_name'  => $u->upazila_name,
                    'district_id'   => $dist?->district_id,
                    'district_name' => $dist?->district_name ?? '',
                    'division_id'   => $div?->id,
                    'division_name' => $div?->name ?? ($div?->bn_name ?? ''),
                ];
            })->values(),
        ]);
    }

    /**
     * @return int[]
     */
    private function resolveMrAssignedUpazilaIds(MarketingRepresentative $mr): array
    {
        $mr->loadMissing('territories');
        $upazilaIds = $mr->territories->pluck('upazila_id')->filter()->all();
        if ($mr->upazila_id) {
            $upazilaIds[] = $mr->upazila_id;
        }

        return array_values(array_unique(array_map('intval', array_filter($upazilaIds))));
    }

    private function resolveMrDefaults(MarketingRepresentative $mr): array
    {
        $mr->loadMissing([
            'user:id,phone',
            'upazila.upazila_district.district_division',
            'district.district_division',
            'division',
            'territories.upazila.upazila_district.district_division',
            'territories.district.district_division',
            'territories.division',
        ]);

        $assignedUpazilaIds = $this->resolveMrAssignedUpazilaIds($mr);
        $assignedCount      = count($assignedUpazilaIds);

        // Auto-select location only when the MR has a single assigned upazila;
        // when multiple upazilas are assigned, let the user pick from the scoped dropdown.
        $singleUpazilaId = $assignedCount === 1 ? $assignedUpazilaIds[0] : null;
        $upazila         = null;
        $district        = null;
        $division        = null;

        if ($singleUpazilaId) {
            $upazila  = ($mr->upazila && (int) $mr->upazila->id === $singleUpazilaId)
                ? $mr->upazila
                : ($mr->territories->firstWhere('upazila_id', $singleUpazilaId)?->upazila ?? Upazila::with('upazila_district.district_division')->find($singleUpazilaId));
            $district = $upazila?->upazila_district ?? $mr->district;
            $division = $district?->district_division ?? $mr->division;
        }

        return [
            'phone'                  => $mr->user?->phone ?: ($mr->mobile ?: ''),
            'assigned_upazila_count' => $assignedCount,
            'upazila_id'             => $upazila?->id,
            'upazila_name'           => $upazila?->upazila_name ?? '',
            'district_id'            => $district?->district_id,
            'district_name'          => $district?->district_name ?? '',
            'division_id'            => $division?->id,
            'division_name'          => $division?->name ?? ($division?->bn_name ?? ''),
        ];
    }

    private function validated(Request $request, ?string $excludeRequestGroupId = null, ?int $excludeRequestId = null): array
    {
        $data = $request->validate([
            'marketing_representative_id' => ['required', 'integer', Rule::exists('marketing_representatives', 'id')],
            'request_type'                => ['required', Rule::in(['specimen', 'sale'])],
            'phone'                       => ['nullable', 'string', 'max:50'],
            'upazila_id'                  => ['nullable', 'integer', Rule::exists('upazilas', 'id')],
            'district_id'                 => ['nullable', 'integer', Rule::exists('districts', 'district_id')],
            'division_id'                 => ['nullable', 'integer', Rule::exists('divisions', 'id')],
            'courier_service'             => ['nullable', 'string', 'max:191'],
            'product_items'               => ['required', 'array', 'min:1'],
            'product_items.*.product_id'  => ['required', 'integer', 'distinct', Rule::exists('products', 'id')],
            'product_items.*.quantity'    => ['required', 'integer', 'min:1', 'max:1000000'],
            'note'                        => ['nullable', 'string', 'max:1000'],
            'request_date'                => ['required', 'date'],
            'status'                      => ['required', Rule::in(array_keys(BookRequest::STATUSES))],
        ]);

        // Resolve district/division from upazila if upazila_id was supplied
        if (!empty($data['upazila_id']) && (empty($data['district_id']) || empty($data['division_id']))) {
            $upz = Upazila::with('upazila_district.district_division')->find((int) $data['upazila_id']);
            if ($upz) {
                $data['district_id'] = $data['district_id'] ?? $upz->upazila_district?->district_id;
                $data['division_id'] = $data['division_id'] ?? $upz->upazila_district?->district_division_id;
            }
        }

        // Validate upazila belongs to selected MR's assigned territories when provided
        $mr = MarketingRepresentative::find((int) $data['marketing_representative_id']);
        if ($mr) {
            $assignedUpazilaIds = $this->resolveMrAssignedUpazilaIds($mr);
            if (!empty($data['upazila_id']) && !in_array((int) $data['upazila_id'], $assignedUpazilaIds, true)) {
                throw ValidationException::withMessages([
                    'upazila_id' => ['Selected upazila does not belong to this representative\'s assigned territories.'],
                ]);
            }

            $defaults = $this->resolveMrDefaults($mr);
            $data['phone']       = !empty(trim((string) ($data['phone'] ?? ''))) ? trim((string) $data['phone']) : ($defaults['phone'] ?: null);
            $data['upazila_id']  = $data['upazila_id'] ?? $defaults['upazila_id'];
            $data['district_id'] = $data['district_id'] ?? $defaults['district_id'];
            $data['division_id'] = $data['division_id'] ?? $defaults['division_id'];
        }

        $data['courier_service'] = isset($data['courier_service']) && trim((string) $data['courier_service']) !== ''
            ? trim((string) $data['courier_service'])
            : null;

        $products = $data['product_items'];
        unset($data['product_items']);

        return [$data, $products];
    }
}
