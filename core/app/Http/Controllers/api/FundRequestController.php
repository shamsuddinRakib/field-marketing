<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FundRequestResource;
use App\Models\backend\CurrentFund;
use App\Models\backend\FundDistribution;
use App\Models\backend\FundRequest;
use App\Models\backend\FundTransferLedger;
use App\Models\backend\MarketingRepresentative;
use App\Models\backend\Upazila;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FundRequestController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(
            max((int) $request->input('per_page', 10), 1),
            100
        );

        $userId = auth('sanctum')->id() ?: auth()->id();

        $query = FundRequest::with($this->fundRequestRelations())
            ->where('user_id', $userId);

        // Optional status filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $fundRequests = $query
            ->latest('id')
            ->paginate($perPage);

        $currentBalance = (float) (CurrentFund::where('user_id', $userId)->value('balance') ?? 0.0);

        return response()->json([
            'success'              => true,
            'message'              => 'Fund requests fetched successfully.',
            'current_fund_balance' => $currentBalance,
            'collection_types'     => collect(FundRequest::COLLECTION_TYPES)->map(fn($label, $key) => [
                'key'   => $key,
                'label' => $label,
            ])->values(),
            'data'                 => FundRequestResource::collection(
                $fundRequests->items()
            ),
            'pagination' => [
                'current_page' => $fundRequests->currentPage(),
                'per_page' => $fundRequests->perPage(),
                'total' => $fundRequests->total(),
                'last_page' => $fundRequests->lastPage(),
                'from' => $fundRequests->firstItem(),
                'to' => $fundRequests->lastItem(),
            ],
        ]);
    }


    public function store(Request $request)
    {
        $data = $request->validate([
            'amount'      => ['required', 'numeric', 'min:1'],
            'note'        => ['nullable', 'string'],
            'phone'       => ['nullable', 'string', 'max:50'],
            'upazila_id'  => ['nullable', 'integer', Rule::exists('upazilas', 'id')],
            'district_id' => ['nullable', 'integer', Rule::exists('districts', 'district_id')],
            'division_id' => ['nullable', 'integer', Rule::exists('divisions', 'id')],
        ]);

        $userId = auth('sanctum')->id() ?: auth()->id();
        $mr = MarketingRepresentative::where('user_id', $userId)->first();

        [$phone, $upazilaId, $districtId, $divisionId, $territoryError] = $this->resolveRequestContactAndLocation($data, $mr);
        if ($territoryError) {
            return $territoryError;
        }

        $fundRequest = FundRequest::create([
            'user_id'     => $userId,
            'phone'       => $phone,
            'upazila_id'  => $upazilaId,
            'district_id' => $districtId,
            'division_id' => $divisionId,
            'amount'      => $data['amount'],
            'note'        => $data['note'] ?? '',
            'status'      => 'pending',
        ]);

        $fundRequest->load($this->fundRequestRelations());

        \App\Services\NotificationService::notifyAdmins(
            'New Fund Request',
            trim(($request->user()?->name ?: 'MR') . ' requested ' . number_format((float) $fundRequest->amount, 2) . ' BDT.'),
            'fund_request',
            (int) $fundRequest->id,
            route('fund-request.index')
        );

        return response()->json([
            'success' => true,
            'message' => 'Fund request created successfully.',
            'data' => new FundRequestResource($fundRequest),
        ], 201);
    }

    public function show($id)
    {
        $fundRequest = FundRequest::with($this->fundRequestRelations())
            ->where('id', $id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$fundRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Fund request not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Fund request fetched successfully.',
            'data' => new FundRequestResource($fundRequest),
        ]);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'amount'      => ['required', 'numeric', 'min:1'],
            'note'        => ['nullable', 'string'],
            'phone'       => ['nullable', 'string', 'max:50'],
            'upazila_id'  => ['nullable', 'integer', Rule::exists('upazilas', 'id')],
            'district_id' => ['nullable', 'integer', Rule::exists('districts', 'district_id')],
            'division_id' => ['nullable', 'integer', Rule::exists('divisions', 'id')],
        ]);

        $userId = auth('sanctum')->id() ?: auth()->id();
        $fundRequest = FundRequest::where('id', $id)
            ->where('user_id', $userId)
            ->first();

        if (!$fundRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Fund request not found.',
            ], 404);
        }

        if ($fundRequest->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Only pending fund requests can be edited.',
            ], 403);
        }

        $mr = MarketingRepresentative::where('user_id', $userId)->first();
        [$phone, $upazilaId, $districtId, $divisionId, $territoryError] = $this->resolveRequestContactAndLocation($data, $mr, $fundRequest);
        if ($territoryError) {
            return $territoryError;
        }

        $fundRequest->update([
            'phone'       => $phone,
            'upazila_id'  => $upazilaId,
            'district_id' => $districtId,
            'division_id' => $divisionId,
            'amount'      => $data['amount'],
            'note'        => $data['note'] ?? '',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Fund request updated successfully.',
            'data' => new FundRequestResource(
                $fundRequest->fresh($this->fundRequestRelations())
            ),
        ]);
    }

    private function fundRequestRelations(): array
    {
        return [
            'fundDistribution.library:id,library_name',
            'library:id,library_name',
            'upazila:id,upazila_name',
            'district:district_id,district_name',
            'division:id,name,bn_name',
        ];
    }

    private function resolveRequestContactAndLocation(array $data, ?MarketingRepresentative $mr, ?FundRequest $existing = null): array
    {
        $assignedUpazilaIds = [];
        if ($mr) {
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
        }

        $phone = array_key_exists('phone', $data) && trim((string) $data['phone']) !== ''
            ? trim((string) $data['phone'])
            : ($existing?->phone ?: ($mr?->user?->phone ?: ($mr?->mobile ?: auth()->user()?->phone)));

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

        if (empty($upazilaId) && !$existing && $singleUpazilaId && $mr) {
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
        $fundRequest = FundRequest::where('id', $id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$fundRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Fund request not found.',
            ], 404);
        }

        if ($fundRequest->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Only pending fund requests can be deleted.',
            ], 403);
        }

        $fundRequest->delete();

        return response()->json([
            'success' => true,
            'message' => 'Fund request deleted successfully.',
        ]);
    }

    /**
     * MR reports receipt of requested funds (money) once collected in hand/account.
     * Records collection_type, library_id, collection_source, received_amount, received_at, and received_note
     * for Admin verification. CurrentFund & FundTransferLedger are updated when Admin confirms Delivered.
     */
    public function confirmReceipt(Request $request, $id)
    {
        $request->validate([
            'received_amount'   => ['nullable', 'numeric', 'min:0.01'],
            'collection_type'   => ['nullable', 'string', 'in:' . implode(',', array_keys(FundRequest::COLLECTION_TYPES))],
            'library_id'        => ['nullable', 'integer', 'exists:libraries,id'],
            'collection_source' => ['nullable', 'string', 'max:250'],
            'received_note'     => ['nullable', 'string', 'max:500'],
            'note'              => ['nullable', 'string', 'max:500'],
        ]);

        $collectionType = $request->filled('collection_type') ? trim((string) $request->input('collection_type')) : null;
        $libraryId = $collectionType === 'library' && $request->filled('library_id')
            ? (int) $request->input('library_id')
            : null;
        $collectionSource = trim((string) $request->input('collection_source', ''));
        $collectionSource = $collectionSource !== '' ? $collectionSource : null;

        if ($collectionType === 'library' && empty($libraryId) && empty($collectionSource)) {
            return response()->json([
                'success' => false,
                'message' => 'Please select a library or enter the library details.',
            ], 422);
        }

        $userId = auth('sanctum')->id() ?: auth()->id();

        $receivedNote = $request->input('received_note', $request->input('note', null));
        $now = now();

        DB::beginTransaction();
        try {
            $fundRequest = FundRequest::with(['fundDistribution.library:id,library_name', 'library:id,library_name'])
                ->where('id', $id)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if (!$fundRequest) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Fund request not found.',
                ], 404);
            }

            if ($fundRequest->status === 'received' || !is_null($fundRequest->received_at)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'This fund request has already been confirmed.',
                ], 422);
            }

            if ($fundRequest->status === 'pending') {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'This fund request is still pending admin approval.',
                ], 422);
            }

            if (in_array($fundRequest->status, ['rejected', 'cancelled', 'void'], true)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'This fund request has been ' . $fundRequest->status . ' and cannot be reported.',
                ], 422);
            }

            $isPreDelivered = $fundRequest->fundDistribution && $fundRequest->fundDistribution->status === 'delivered';

            if (
                !is_null($fundRequest->received_at)
                || (
                    !$isPreDelivered
                    && (
                        !is_null($fundRequest->received_amount)
                        || !is_null($fundRequest->fundDistribution?->received_at)
                        || !is_null($fundRequest->fundDistribution?->received_amount)
                    )
                )
            ) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'You have already submitted the received amount. Waiting for admin confirmation.',
                ], 422);
            }

            $requestedAmount = (float) $fundRequest->amount;
            $actualAmount = $request->filled('received_amount')
                ? round((float) $request->input('received_amount'), 2)
                : $requestedAmount;

            if ($actualAmount > $requestedAmount) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Received amount cannot exceed the requested amount (' . number_format($requestedAmount, 2) . ').',
                    'errors'  => [
                        'received_amount' => ['Received amount cannot exceed the requested amount (' . number_format($requestedAmount, 2) . ').'],
                    ],
                ], 422);
            }

            $shortAmount = max(0.0, round($requestedAmount - $actualAmount, 2));
            $extraAmount = 0.0;

            $distribution = $fundRequest->fundDistribution;
            if (!$distribution) {
                $distribution = FundDistribution::with('library:id,library_name')
                    ->where('fund_request_id', $fundRequest->id)
                    ->lockForUpdate()
                    ->first();
            }

            $isPreDelivered = $distribution && $distribution->status === 'delivered';

            if ($collectionType !== null) {
                $fundRequest->collection_type = $collectionType;
                $fundRequest->library_id = $libraryId;
                $fundRequest->collection_source = $collectionSource;
            } elseif ($collectionSource !== null) {
                $fundRequest->collection_source = $collectionSource;
            }
            $fundRequest->received_amount = $actualAmount;
            $fundRequest->received_at = $now;
            $fundRequest->received_note = $receivedNote;

            if ($isPreDelivered) {
                // Distribution was already delivered & credited on Admin approval:
                // mark FundRequest received without double-crediting CurrentFund; adjust only if short.
                $fundRequest->status = 'received';
                $fundRequest->save();

                if ($collectionType !== null) {
                    $distribution->collection_type = $collectionType;
                    $distribution->library_id = $libraryId;
                    $distribution->collection_source = $collectionSource;
                } elseif ($collectionSource !== null) {
                    $distribution->collection_source = $collectionSource;
                }
                $distribution->received_amount = $actualAmount;
                $distribution->received_at = $now;
                $distribution->save();

                if ($shortAmount > 0) {
                    $stock = CurrentFund::where('user_id', $userId)->lockForUpdate()->first();
                    if ($stock) {
                        $stock->balance = max(0.0, round((float) $stock->balance - $shortAmount, 2));
                        $stock->save();
                    }

                    FundTransferLedger::create([
                        'ref_type'  => 'Distribution',
                        'ref_id'    => $distribution->id,
                        'amount'    => $shortAmount,
                        'direction' => 'OUT',
                        'note'      => "Short amount adjustment for Fund Request #{$fundRequest->id} (Requested: {$requestedAmount}, Received: {$actualAmount})" . ($receivedNote ? " ({$receivedNote})" : ''),
                    ]);
                }

                DB::commit();

                \App\Services\NotificationService::notifyAdmins(
                    'Fund Receipt Confirmed',
                    trim(($request->user()?->name ?: 'MR') . ' confirmed ' . number_format($actualAmount, 2) . ' BDT for fund request #' . $fundRequest->id . '.'),
                    'fund_request',
                    (int) $fundRequest->id,
                    route('fund-request.index')
                );

                $currentBalance = (float) (CurrentFund::where('user_id', $userId)->value('balance') ?? 0.0);

                return response()->json([
                    'success'                     => true,
                    'message'                     => 'Fund receipt confirmed successfully.',
                    'requested_amount'            => $requestedAmount,
                    'reported_amount'             => $actualAmount,
                    'received_amount'             => $actualAmount,
                    'short_amount'                => $shortAmount,
                    'extra_amount'                => 0.0,
                    'awaiting_admin_confirmation' => false,
                    'current_fund_balance'        => $currentBalance,
                    'data'                        => new FundRequestResource($fundRequest->fresh($this->fundRequestRelations())),
                ]);
            }

            // MR confirms receipt: mark FundRequest received, deliver distribution, and credit CurrentFund
            $fundRequest->status = 'received';
            $fundRequest->save();

            if (!$distribution) {
                $distribution = FundDistribution::create([
                    'user_id'           => $userId,
                    'fund_request_id'   => $fundRequest->id,
                    'amount'            => $requestedAmount,
                    'received_amount'   => $actualAmount,
                    'received_at'       => $now,
                    'collection_type'   => $collectionType,
                    'library_id'        => $libraryId,
                    'collection_source' => $collectionSource,
                    'note'              => 'Requisition #' . $fundRequest->id . ($fundRequest->note ? ' (' . $fundRequest->note . ')' : ''),
                    'status'            => 'delivered',
                ]);
            } else {
                if ($collectionType !== null) {
                    $distribution->collection_type = $collectionType;
                    $distribution->library_id = $libraryId;
                    $distribution->collection_source = $collectionSource;
                } elseif ($collectionSource !== null) {
                    $distribution->collection_source = $collectionSource;
                }
                $distribution->received_amount = $actualAmount;
                $distribution->received_at = $now;
                $distribution->status = 'delivered';
                $distribution->save();
            }

            $stock = CurrentFund::where('user_id', $userId)->lockForUpdate()->first();
            if ($stock) {
                $stock->increment('balance', $actualAmount);
            } else {
                CurrentFund::create([
                    'user_id' => $userId,
                    'balance' => $actualAmount,
                ]);
            }

            FundTransferLedger::create([
                'ref_type'  => 'Distribution',
                'ref_id'    => $distribution->id,
                'amount'    => $actualAmount,
                'direction' => 'IN',
                'note'      => "Fund Request #{$fundRequest->id} received by MR" . ($receivedNote ? " ({$receivedNote})" : ''),
            ]);

            DB::commit();

            \App\Services\NotificationService::notifyAdmins(
                'Fund Receipt Confirmed',
                trim(($request->user()?->name ?: 'MR') . ' confirmed receipt of ' . number_format($actualAmount, 2) . ' BDT for fund request #' . $fundRequest->id . '.'),
                'fund_request',
                (int) $fundRequest->id,
                route('fund-request.index')
            );

            $currentBalance = (float) (CurrentFund::where('user_id', $userId)->value('balance') ?? 0.0);

            return response()->json([
                'success'                     => true,
                'message'                     => 'Fund receipt confirmed and added to your balance.',
                'requested_amount'            => $requestedAmount,
                'reported_amount'             => $actualAmount,
                'received_amount'             => $actualAmount,
                'short_amount'                => $shortAmount,
                'extra_amount'                => $extraAmount,
                'awaiting_admin_confirmation' => false,
                'current_fund_balance'        => $currentBalance,
                'data'                        => new FundRequestResource($fundRequest->fresh($this->fundRequestRelations())),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit received amount: ' . $e->getMessage(),
            ], 500);
        }
    }
}
