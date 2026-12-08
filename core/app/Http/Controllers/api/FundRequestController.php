<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FundRequestResource;
use App\Models\backend\CurrentFund;
use App\Models\backend\FundDistribution;
use App\Models\backend\FundRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FundRequestController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(
            max((int) $request->input('per_page', 10), 1),
            100
        );

        $userId = auth('sanctum')->id() ?: auth()->id();

        $query = FundRequest::with([
                'fundDistribution.library:id,library_name',
                'library:id,library_name',
            ])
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
            'collection_types'     => collect(FundRequest::COLLECTION_TYPES)->map(fn ($label, $key) => [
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
        $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'note' => ['nullable', 'string'],
        ]);

        $fundRequest = FundRequest::create([
            'user_id' => auth()->id(),
            'amount' => $request->amount,
            'note' => $request->note ?? '',
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Fund request created successfully.',
            'data' => new FundRequestResource($fundRequest),
        ], 201);
    }

    public function show($id)
    {
        $fundRequest = FundRequest::with([
                'fundDistribution.library:id,library_name',
                'library:id,library_name',
            ])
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
        $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'note' => ['nullable', 'string'],
        ]);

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
                'message' => 'Only pending fund requests can be edited.',
            ], 403);
        }

        $fundRequest->update([
            'amount' => $request->amount,
            'note' => $request->note ?? '',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Fund request updated successfully.',
            'data' => new FundRequestResource(
                $fundRequest->fresh(['fundDistribution.library:id,library_name', 'library:id,library_name'])
            ),
        ]);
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

            if ($fundRequest->status === 'received' || $fundRequest->fundDistribution?->status === 'delivered') {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'This fund request has already been confirmed by admin.',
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

            if (
                !is_null($fundRequest->received_at)
                || !is_null($fundRequest->received_amount)
                || !is_null($fundRequest->fundDistribution?->received_at)
                || !is_null($fundRequest->fundDistribution?->received_amount)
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
            $shortAmount = max(0.0, round($requestedAmount - $actualAmount, 2));
            $extraAmount = max(0.0, round($actualAmount - $requestedAmount, 2));

            // 1. Record MR reported source, amount & timestamp; keep status as 'approved' until Admin confirms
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
            $fundRequest->save();

            // 2. Mirror reported source & amount on linked pending FundDistribution so Admin sees it immediately
            $distribution = $fundRequest->fundDistribution;
            if (!$distribution) {
                $distribution = FundDistribution::with('library:id,library_name')
                    ->where('fund_request_id', $fundRequest->id)
                    ->lockForUpdate()
                    ->first();
            }

            if ($distribution && $distribution->status !== 'delivered') {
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
            }

            DB::commit();

            $currentBalance = (float) (CurrentFund::where('user_id', $userId)->value('balance') ?? 0.0);

            return response()->json([
                'success'                    => true,
                'message'                    => 'Received amount submitted successfully. Waiting for admin confirmation.',
                'requested_amount'           => $requestedAmount,
                'reported_amount'            => $actualAmount,
                'received_amount'            => $actualAmount,
                'short_amount'               => $shortAmount,
                'extra_amount'               => $extraAmount,
                'awaiting_admin_confirmation' => true,
                'current_fund_balance'       => $currentBalance,
                'data'                       => new FundRequestResource($fundRequest->fresh(['fundDistribution.library:id,library_name', 'library:id,library_name'])),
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
