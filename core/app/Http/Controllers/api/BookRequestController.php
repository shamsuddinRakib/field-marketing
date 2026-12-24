<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookRequestResource;
use App\Models\backend\BookRequest;
use App\Models\backend\CurrentStock;
use App\Models\backend\MarketingRepresentative;
use App\Models\backend\ProductDistribution;
use App\Models\backend\StockLedger;
use App\Models\backend\Upazila;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BookRequestController extends Controller
{
    /**
     * Return all requests that authenticated user has made with pagination and optional status filter
     */
    public function index(Request $request)
    {
        $mr = MarketingRepresentative::where('user_id', auth()->id())
            ->firstOrFail();

        $perPage = min(
            max((int) $request->input('per_page', 10), 1),
            100
        );

        $query = BookRequest::with($this->bookRequestRelations())
            ->where('marketing_representative_id', $mr->id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $bookRequests = $query
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Book requests fetched successfully.',
            'stock_summary' => InventoryController::buildSummaryForUser((int) auth()->id(), $request->input('request_type')),
            'data' => BookRequestResource::collection($bookRequests->items()),
            'pagination' => [
                'current_page' => $bookRequests->currentPage(),
                'per_page' => $bookRequests->perPage(),
                'total' => $bookRequests->total(),
                'last_page' => $bookRequests->lastPage(),
                'from' => $bookRequests->firstItem(),
                'to' => $bookRequests->lastItem(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'request_type'    => ['nullable', 'string', 'in:specimen,sale'],
            'phone'           => ['nullable', 'string', 'max:50'],
            'upazila_id'      => ['nullable', 'integer', Rule::exists('upazilas', 'id')],
            'district_id'     => ['nullable', 'integer', Rule::exists('districts', 'district_id')],
            'division_id'     => ['nullable', 'integer', Rule::exists('divisions', 'id')],
            'courier_service' => ['nullable', 'string', 'max:191'],
            'product_id'      => ['required', 'array'],
            'product_id.*'    => ['required', 'integer', 'exists:products,id'],
            'quantity'        => ['required', 'array'],
            'quantity.*'      => ['required', 'integer', 'min:1'],
            'note'            => ['nullable', 'string'],
            'request_date'    => ['nullable', 'date'],
        ]);

        if (count($data['product_id']) !== count($data['quantity'])) {
            return response()->json([
                'success' => false,
                'message' => 'Product and quantity counts must match.',
            ], 422);
        }

        $mr = MarketingRepresentative::where('user_id', auth()->id())->first();

        if (!$mr) {
            return response()->json([
                'success' => false,
                'message' => 'Marketing representative profile not found.',
            ], 404);
        }

        [$phone, $upazilaId, $districtId, $divisionId, $territoryError] = $this->resolveRequestContactAndLocation($data, $mr);
        if ($territoryError) {
            return $territoryError;
        }
        $courierService = isset($data['courier_service']) && trim((string) $data['courier_service']) !== ''
            ? trim((string) $data['courier_service'])
            : null;

        $bookRequest = null;

        DB::beginTransaction();

        try {
            $bookRequest = BookRequest::create([
                'marketing_representative_id' => $mr->id,
                'request_group_id' => (string) Str::uuid(),
                'request_type'     => $data['request_type'] ?? 'specimen',
                'phone'            => $phone,
                'upazila_id'       => $upazilaId,
                'district_id'      => $districtId,
                'division_id'      => $divisionId,
                'courier_service'  => $courierService,
                'quantity'         => (int) collect($data['quantity'])->sum(),
                'note'             => $data['note'] ?? null,
                'request_date'     => $data['request_date'] ?? now()->toDateString(),
                'status'           => 'pending',
            ]);

            foreach ($data['product_id'] as $index => $productId) {
                $bookRequest->items()->create([
                    'product_id' => $productId,
                    'quantity' => $data['quantity'][$index],
                ]);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Book request creation failed',
                'error' => $e->getMessage()
            ], 500);
        }

        $bookRequest->load($this->bookRequestRelations());

        \App\Services\NotificationService::notifyAdmins(
            'New Book Request',
            trim(($request->user()?->name ?: 'MR') . ' submitted book request #' . $bookRequest->id . '.'),
            'book_request',
            (int) $bookRequest->id,
            route('book-request.book-requests.index')
        );

        return response()->json([
            'success' => true,
            'message' => 'Book request created successfully.',
            'data' => new BookRequestResource($bookRequest),
        ], 201);
    }

    public function show($id)
    {
        $mr = MarketingRepresentative::where('user_id', auth()->id())->firstOrFail();

        $bookRequest = BookRequest::with($this->bookRequestRelations())
            ->where('id', $id)
            ->where('marketing_representative_id', $mr->id)
            ->first();

        if (!$bookRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Book request not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Book request fetched successfully.',
            'data' => new BookRequestResource($bookRequest),
        ]);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'request_type'    => ['nullable', 'string', 'in:specimen,sale'],
            'phone'           => ['nullable', 'string', 'max:50'],
            'upazila_id'      => ['nullable', 'integer', Rule::exists('upazilas', 'id')],
            'district_id'     => ['nullable', 'integer', Rule::exists('districts', 'district_id')],
            'division_id'     => ['nullable', 'integer', Rule::exists('divisions', 'id')],
            'courier_service' => ['nullable', 'string', 'max:191'],
            'product_id'      => ['required', 'array'],
            'product_id.*'    => ['required', 'integer', 'exists:products,id'],
            'quantity'        => ['required', 'array'],
            'quantity.*'      => ['required', 'integer', 'min:1'],
            'note'            => ['nullable', 'string'],
            'request_date'    => ['nullable', 'date'],
        ]);

        if (count($data['product_id']) !== count($data['quantity'])) {
            return response()->json([
                'success' => false,
                'message' => 'Product and quantity counts must match.',
            ], 422);
        }

        $mr = MarketingRepresentative::where('user_id', auth()->id())->first();

        if (!$mr) {
            return response()->json([
                'success' => false,
                'message' => 'Marketing representative profile not found.',
            ], 404);
        }

        $bookRequest = BookRequest::where('id', $id)
            ->where('marketing_representative_id', $mr->id)
            ->first();

        if (!$bookRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Book request not found.',
            ], 404);
        }

        if ($bookRequest->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Only pending book requests can be edited.',
            ], 403);
        }

        [$phone, $upazilaId, $districtId, $divisionId, $territoryError] = $this->resolveRequestContactAndLocation($data, $mr, $bookRequest);
        if ($territoryError) {
            return $territoryError;
        }

        DB::beginTransaction();

        try {
            $bookRequest->update([
                'request_type'    => $data['request_type'] ?? $bookRequest->request_type,
                'phone'           => $phone,
                'upazila_id'      => $upazilaId,
                'district_id'     => $districtId,
                'division_id'     => $divisionId,
                'courier_service' => array_key_exists('courier_service', $data)
                    ? (trim((string) $data['courier_service']) !== '' ? trim((string) $data['courier_service']) : null)
                    : $bookRequest->courier_service,
                'quantity'        => (int) collect($data['quantity'])->sum(),
                'note'            => $data['note'] ?? $bookRequest->note,
                'request_date'    => $data['request_date'] ?? $bookRequest->request_date,
            ]);

            // Purono items delete kore notun items create kora holo
            $bookRequest->items()->delete();

            foreach ($data['product_id'] as $index => $productId) {
                $bookRequest->items()->create([
                    'product_id' => $productId,
                    'quantity' => $data['quantity'][$index],
                ]);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Book request update failed',
                'error' => $e->getMessage()
            ], 500);
        }

        $bookRequest->load($this->bookRequestRelations());

        return response()->json([
            'success' => true,
            'message' => 'Book request updated successfully.',
            'data' => new BookRequestResource($bookRequest),
        ]);
    }

    private function bookRequestRelations(): array
    {
        return [
            'items.product:id,name,slug,sku,brand_id',
            'upazila:id,upazila_name',
            'district:district_id,district_name',
            'division:id,name,bn_name',
        ];
    }

    private function resolveRequestContactAndLocation(array $data, MarketingRepresentative $mr, ?BookRequest $existing = null): array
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

        $assignedUpazilaIds = $mr->territories->pluck('upazila_id')->filter()->all();
        if ($mr->upazila_id) {
            $assignedUpazilaIds[] = $mr->upazila_id;
        }
        $assignedUpazilaIds = array_values(array_unique(array_map('intval', array_filter($assignedUpazilaIds))));

        if (!empty($data['upazila_id']) && !in_array((int) $data['upazila_id'], $assignedUpazilaIds, true)) {
            $err = response()->json([
                'success' => false,
                'message' => 'Selected upazila does not belong to your assigned territories.',
                'errors'  => [
                    'upazila_id' => ['Selected upazila does not belong to your assigned territories.'],
                ],
            ], 422);
            return [null, null, null, null, $err];
        }

        $phone = array_key_exists('phone', $data) && trim((string) $data['phone']) !== ''
            ? trim((string) $data['phone'])
            : ($existing?->phone ?: ($mr->user?->phone ?: ($mr->mobile ?: null)));

        // Auto-pick single assigned upazila if none explicitly provided;
        // if MR has multiple assigned upazilas, respect MR's explicit selection (or keep existing/null).
        $singleUpazilaId = count($assignedUpazilaIds) === 1 ? $assignedUpazilaIds[0] : null;
        $upazilaId       = $data['upazila_id'] ?? $existing?->upazila_id ?? $singleUpazilaId;
        $districtId      = $data['district_id'] ?? null;
        $divisionId      = $data['division_id'] ?? null;

        if (!empty($upazilaId) && (empty($districtId) || empty($divisionId))) {
            $upz = Upazila::with('upazila_district')->find((int) $upazilaId);
            if ($upz) {
                $districtId = $districtId ?? $upz->upazila_district?->district_id;
                $divisionId = $divisionId ?? $upz->upazila_district?->district_division_id;
            }
        }

        if (empty($upazilaId) && !$existing && $singleUpazilaId) {
            $districtId = $districtId ?? $mr->district_id;
            $divisionId = $divisionId ?? $mr->division_id;
        } elseif ($existing) {
            $districtId = $districtId ?? $existing->district_id;
            $divisionId = $divisionId ?? $existing->division_id;
        }

        return [$phone, $upazilaId, $districtId, $divisionId, null];
    }

    public function destroy($id)
    {
        $mr = MarketingRepresentative::where('user_id', auth()->id())->first();

        if (!$mr) {
            return response()->json([
                'success' => false,
                'message' => 'Marketing representative profile not found.',
            ], 404);
        }

        $bookRequest = BookRequest::where('id', $id)
            ->where('marketing_representative_id', $mr->id)
            ->first();

        if (!$bookRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Book request not found.',
            ], 404);
        }

        if ($bookRequest->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Only pending book requests can be deleted.',
            ], 403);
        }

        DB::beginTransaction();
        try {
            $bookRequest->items()->delete();
            $bookRequest->delete();
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Book request deletion failed',
                'error' => $e->getMessage()
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Book request deleted successfully.',
        ]);
    }

    /**
     * MR confirms receipt of requested books once received in hand.
     * Transitions status to 'received', records received_at,
     * and credits the items into MR's CurrentStock & StockLedger.
     */
    public function confirmReceipt(Request $request, $id)
    {
        $mr = MarketingRepresentative::where('user_id', auth()->id())->first();

        if (!$mr) {
            return response()->json([
                'success' => false,
                'message' => 'Marketing representative profile not found.',
            ], 404);
        }

        $bookRequest = BookRequest::with(['items.product', 'distribution.items'])
            ->where('id', $id)
            ->where('marketing_representative_id', $mr->id)
            ->first();

        if (!$bookRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Book request not found.',
            ], 404);
        }

        if ($bookRequest->status === 'received' || !is_null($bookRequest->received_at)) {
            return response()->json([
                'success' => false,
                'message' => 'This book request has already been marked as received.',
            ], 422);
        }

        if ($bookRequest->status === 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'This book request is still pending admin approval or dispatch.',
            ], 422);
        }

        if ($bookRequest->status === 'rejected') {
            return response()->json([
                'success' => false,
                'message' => 'This book request has been rejected and cannot be confirmed.',
            ], 422);
        }

        $receivedNote = $request->input('received_note', $request->input('note', null));
        $now = now();

        DB::beginTransaction();
        try {
            // If part of a grouped request, mark all items in group as received
            $requestsToUpdate = $bookRequest->request_group_id
                ? BookRequest::where('request_group_id', $bookRequest->request_group_id)->get()
                : collect([$bookRequest]);

            foreach ($requestsToUpdate as $reqItem) {
                $reqItem->update([
                    'status' => 'received',
                    'received_at' => $now,
                    'received_note' => $receivedNote,
                ]);
            }

            // Check linked ProductDistribution
            $distribution = null;
            if ($bookRequest->product_distribution_id) {
                $distribution = ProductDistribution::with('items')->find($bookRequest->product_distribution_id);
            }

            $distType = in_array($bookRequest->request_type, ['specimen', 'sale'])
                ? $bookRequest->request_type
                : ($distribution->distribution_type ?? 'specimen');

            if ($distribution && $distribution->status !== 'delivered') {
                // Fulfill through distribution items
                foreach ($distribution->items as $item) {
                    $stock = CurrentStock::where('user_id', $distribution->user_id)
                        ->where('product_id', $item->product_id)
                        ->lockForUpdate()
                        ->first();

                    if ($stock) {
                        if ($distType === 'sale') {
                            $stock->increment('sale_stock', $item->quantity);
                        } else {
                            $stock->increment('specimen_stock', $item->quantity);
                        }
                        $stock->current_stock = (int) $stock->specimen_stock + (int) $stock->sale_stock;
                        $stock->save();
                    } else {
                        CurrentStock::create([
                            'user_id'        => $distribution->user_id,
                            'product_id'     => $item->product_id,
                            'specimen_stock' => $distType === 'specimen' ? $item->quantity : 0,
                            'sale_stock'     => $distType === 'sale' ? $item->quantity : 0,
                            'current_stock'  => $item->quantity,
                        ]);
                    }

                    StockLedger::create([
                        'ref_type'   => 'Distribution',
                        'ref_id'     => $distribution->id,
                        'product_id' => $item->product_id,
                        'stock_type' => $distType,
                        'quantity'   => $item->quantity,
                        'direction'  => 'IN',
                        'note'       => 'MR confirmed receipt for Book Request #' . $bookRequest->id . ($receivedNote ? " ($receivedNote)" : ''),
                    ]);
                }

                $distribution->status = 'delivered';
                $distribution->received_at = $now;
                $distribution->save();
            } elseif (!$distribution) {
                // If direct approval without a separate distribution record, credit stock directly from book_request_items
                $items = $bookRequest->request_group_id
                    ? BookRequest::where('request_group_id', $bookRequest->request_group_id)->with('items')->get()->flatMap(fn($r) => $r->items)
                    : $bookRequest->items;

                foreach ($items as $item) {
                    $stock = CurrentStock::where('user_id', $mr->user_id)
                        ->where('product_id', $item->product_id)
                        ->lockForUpdate()
                        ->first();

                    if ($stock) {
                        if ($distType === 'sale') {
                            $stock->increment('sale_stock', $item->quantity);
                        } else {
                            $stock->increment('specimen_stock', $item->quantity);
                        }
                        $stock->current_stock = (int) $stock->specimen_stock + (int) $stock->sale_stock;
                        $stock->save();
                    } else {
                        CurrentStock::create([
                            'user_id'        => $mr->user_id,
                            'product_id'     => $item->product_id,
                            'specimen_stock' => $distType === 'specimen' ? $item->quantity : 0,
                            'sale_stock'     => $distType === 'sale' ? $item->quantity : 0,
                            'current_stock'  => $item->quantity,
                        ]);
                    }

                    StockLedger::create([
                        'ref_type'   => 'BookRequest',
                        'ref_id'     => $bookRequest->id,
                        'product_id' => $item->product_id,
                        'stock_type' => $distType,
                        'quantity'   => $item->quantity,
                        'direction'  => 'IN',
                        'note'       => 'MR confirmed receipt for Book Request #' . $bookRequest->id . ($receivedNote ? " ($receivedNote)" : ''),
                    ]);
                }
            }

            DB::commit();

            \App\Services\NotificationService::notifyAdmins(
                'Book Request Received',
                trim(($request->user()?->name ?: 'MR') . ' confirmed receipt of book request #' . $bookRequest->id . '.'),
                'book_request',
                (int) $bookRequest->id,
                route('book-request.book-requests.index')
            );

            $bookRequest->refresh()->load($this->bookRequestRelations());

            return response()->json([
                'success' => true,
                'message' => 'Book request receipt confirmed successfully. Products added to your stock.',
                'data' => new BookRequestResource($bookRequest),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to confirm book receipt: ' . $e->getMessage(),
            ], 500);
        }
    }
}
