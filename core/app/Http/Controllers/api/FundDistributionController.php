<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FundDistributionResource;
use App\Models\backend\CurrentFund;
use App\Models\backend\FundDistribution;
use App\Models\backend\FundRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FundDistributionController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(
            max((int) $request->input('per_page', 10), 1),
            100
        );

        $userId = auth('sanctum')->id() ?: auth()->id();

        $query = FundDistribution::with([
                'library:id,library_name',
                'fundRequest:id,amount,received_amount,received_note,collection_type,library_id,collection_source',
            ])
            ->where('user_id', $userId);

        // Optional status filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $fundDistributions = $query
            ->latest('id')
            ->paginate($perPage);

        $currentBalance = (float) (CurrentFund::where('user_id', $userId)->value('balance') ?? 0.0);

        return response()->json([
            'success'              => true,
            'message'              => 'Fund distributions fetched successfully.',
            'current_fund_balance' => $currentBalance,
            'data'                 => FundDistributionResource::collection(
                $fundDistributions->items()
            ),
            'pagination' => [
                'current_page' => $fundDistributions->currentPage(),
                'per_page' => $fundDistributions->perPage(),
                'total' => $fundDistributions->total(),
                'last_page' => $fundDistributions->lastPage(),
                'from' => $fundDistributions->firstItem(),
                'to' => $fundDistributions->lastItem(),
            ],
        ]);
    }

    /**
     * Show a single fund distribution.
     */
    public function show($id)
    {
        $userId = auth('sanctum')->id() ?: auth()->id();

        $fundDistribution = FundDistribution::with([
                'library:id,library_name',
                'fundRequest:id,amount,received_amount,received_note,collection_type,library_id,collection_source',
            ])
            ->where('id', $id)
            ->where('user_id', $userId)
            ->first();

        if (!$fundDistribution) {
            return response()->json([
                'success' => false,
                'message' => 'Fund distribution not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Fund distribution fetched successfully.',
            'data' => new FundDistributionResource($fundDistribution),
        ]);
    }

    /**
     * MR reports receipt of distributed funds (direct or requisition-based).
     * Records received_amount & received_at for Admin verification; Admin confirms Delivered.
     */
    public function confirmReceipt(Request $request, $id)
    {
        $request->validate([
            'received_amount' => ['nullable', 'numeric', 'min:0.01'],
            'received_note'   => ['nullable', 'string', 'max:500'],
            'note'            => ['nullable', 'string', 'max:500'],
        ]);

        $userId = auth('sanctum')->id() ?: auth()->id();
        $receivedNote = $request->input('received_note', $request->input('note', null));
        $now = now();

        DB::beginTransaction();
        try {
            $distribution = FundDistribution::with([
                    'library:id,library_name',
                    'fundRequest:id,amount,received_amount,received_at,received_note,status,collection_type,library_id,collection_source',
                ])
                ->where('id', $id)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if (!$distribution) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Fund distribution not found.',
                ], 404);
            }

            if ($distribution->status === 'delivered') {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'This fund distribution has already been confirmed by admin.',
                ], 422);
            }

            if (!is_null($distribution->received_at) || !is_null($distribution->received_amount)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'You have already submitted the received amount. Waiting for admin confirmation.',
                ], 422);
            }

            $targetAmount = (float) $distribution->amount;
            $actualAmount = $request->filled('received_amount')
                ? round((float) $request->input('received_amount'), 2)
                : $targetAmount;
            $shortAmount = max(0.0, round($targetAmount - $actualAmount, 2));
            $extraAmount = max(0.0, round($actualAmount - $targetAmount, 2));

            $distribution->received_amount = $actualAmount;
            $distribution->received_at = $now;
            if (empty($distribution->fund_request_id) && $receivedNote !== null && trim($receivedNote) !== '') {
                $noteText = trim(($distribution->note ? $distribution->note . ' | ' : '') . 'MR Note: ' . trim($receivedNote));
                $distribution->note = mb_substr($noteText, 0, 250);
            }
            $distribution->save();

            if (!empty($distribution->fund_request_id)) {
                $reqUpdate = [
                    'received_amount' => $actualAmount,
                    'received_at'     => $now,
                ];
                if ($receivedNote !== null) {
                    $reqUpdate['received_note'] = $receivedNote;
                }
                FundRequest::where('id', $distribution->fund_request_id)
                    ->where('status', 'approved')
                    ->update($reqUpdate);
            }

            DB::commit();

            $currentBalance = (float) (CurrentFund::where('user_id', $userId)->value('balance') ?? 0.0);

            return response()->json([
                'success'                     => true,
                'message'                     => 'Received amount submitted successfully. Waiting for admin confirmation.',
                'target_amount'               => $targetAmount,
                'reported_amount'             => $actualAmount,
                'received_amount'             => $actualAmount,
                'short_amount'                => $shortAmount,
                'extra_amount'                => $extraAmount,
                'awaiting_admin_confirmation' => true,
                'current_fund_balance'        => $currentBalance,
                'data'                        => new FundDistributionResource($distribution->fresh([
                    'library:id,library_name',
                    'fundRequest:id,amount,received_amount,received_note,collection_type,library_id,collection_source',
                ])),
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
