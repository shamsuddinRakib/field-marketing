<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FundRequestResource;
use App\Models\backend\CurrentFund;
use App\Models\backend\FundDistribution;
use App\Models\backend\FundRequest;
use App\Models\backend\FundTransferLedger;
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

        $query = FundRequest::with('fundDistribution')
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
            'note' => $request->note,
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
        $fundRequest = FundRequest::where('id', $id)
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
            'note' => $request->note,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Fund request updated successfully.',
            'data' => new FundRequestResource(
                $fundRequest->fresh()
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
     * MR confirms receipt of requested funds (money) once received in hand/account.
     * Transitions status to 'received', records received_at,
     * credits the amount to CurrentFund balance, and logs FundTransferLedger.
     */
    public function confirmReceipt(Request $request, $id)
    {
        $userId = auth('sanctum')->id() ?: auth()->id();

        $fundRequest = FundRequest::with('fundDistribution')
            ->where('id', $id)
            ->where('user_id', $userId)
            ->first();

        if (!$fundRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Fund request not found.',
            ], 404);
        }

        if ($fundRequest->status === 'received' || !is_null($fundRequest->received_at)) {
            return response()->json([
                'success' => false,
                'message' => 'This fund request has already been marked as received.',
            ], 422);
        }

        if ($fundRequest->status === 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'This fund request is still pending admin approval or disbursement.',
            ], 422);
        }

        if (in_array($fundRequest->status, ['rejected', 'cancelled', 'void'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'This fund request has been ' . $fundRequest->status . ' and cannot be confirmed.',
            ], 422);
        }

        $receivedNote = $request->input('received_note', $request->input('note', null));
        $now = now();

        DB::beginTransaction();
        try {
            // 1. Update fund request status
            $fundRequest->status = 'received';
            $fundRequest->received_at = $now;
            $fundRequest->received_note = $receivedNote;
            $fundRequest->save();

            // 2. Check linked FundDistribution
            $distribution = $fundRequest->fundDistribution;
            if (!$distribution) {
                $distribution = FundDistribution::where('fund_request_id', $fundRequest->id)->first();
            }

            if ($distribution) {
                $distribution->status = 'delivered';
                $distribution->received_at = $now;
                $distribution->save();
            }

            // 3. Increment MR CurrentFund balance
            $currentFund = CurrentFund::where('user_id', $userId)->lockForUpdate()->first();
            if ($currentFund) {
                $currentFund->increment('balance', $fundRequest->amount);
            } else {
                $currentFund = CurrentFund::create([
                    'user_id' => $userId,
                    'balance' => $fundRequest->amount,
                ]);
            }

            // 4. Create FundTransferLedger audit log (IN)
            $ledgerNote = 'MR confirmed receipt for Requisition #' . $fundRequest->id . ($receivedNote ? " ($receivedNote)" : '');
            FundTransferLedger::create([
                'ref_type'   => 'Distribution',
                'ref_id'     => $distribution ? $distribution->id : $fundRequest->id,
                'amount'     => (float) $fundRequest->amount,
                'direction'  => 'IN',
                'note'       => $ledgerNote,
            ]);

            DB::commit();

            $newBalance = (float) CurrentFund::where('user_id', $userId)->value('balance');

            return response()->json([
                'success'              => true,
                'message'              => 'Fund receipt confirmed successfully. Balance added to your account.',
                'current_fund_balance' => $newBalance,
                'data'                 => new FundRequestResource($fundRequest->fresh(['fundDistribution'])),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to confirm fund receipt: ' . $e->getMessage(),
            ], 500);
        }
    }
}
