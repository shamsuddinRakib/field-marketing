<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\backend\CurrentFund;
use App\Models\backend\FundTransferLedger;
use App\Models\backend\SaleDeposit;
use App\Models\backend\SpotSale;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleAmountDepositController extends Controller
{
    /**
     * Get list of sale amount deposits for the authenticated MR.
     */
    public function index(Request $request)
    {
        $userId = auth('sanctum')->id() ?: auth()->id();

        $query = SaleDeposit::where('user_id', $userId)
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date')) {
            $query->whereDate('deposit_date', $request->date);
        }

        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);
        $deposits = $query->paginate($perPage);

        $totalApproved = (float) SaleDeposit::where('user_id', $userId)->where('status', 'approved')->sum('amount');
        $totalPending  = (float) SaleDeposit::where('user_id', $userId)->where('status', 'pending')->sum('amount');
        $totalSpotSale = (float) SpotSale::where('user_id', $userId)->where('status', 'approved')->sum('total');
        $currentSpotCash = max(0.0, round($totalSpotSale - $totalApproved, 2));
        $totalFundBalance = (float) (CurrentFund::where('user_id', $userId)->value('balance') ?? 0.0);

        return response()->json([
            'success' => true,
            'message' => 'Sale deposits fetched successfully.',
            'summary' => [
                'total_spot_sale'         => $totalSpotSale,
                'total_deposited'         => $totalApproved,
                'total_pending'           => $totalPending,
                'current_spot_sale_cash'  => $currentSpotCash,
                'available_to_deposit'    => SaleDeposit::availableCashForUser((int) $userId),
                'total_fund_balance'      => $totalFundBalance,
                
                'total_sale_amount'       => $totalSpotSale,
                'current_balance'         => $currentSpotCash,
            ],
            'data'       => $deposits->items(),
            'pagination' => [
                'current_page'  => $deposits->currentPage(),
                'last_page'     => $deposits->lastPage(),
                'per_page'      => $deposits->perPage(),
                'total'         => $deposits->total(),
                'next_page_url' => $deposits->nextPageUrl(),
                'prev_page_url' => $deposits->previousPageUrl(),
            ],
        ]);
    }

    /**
     * MR submits a sale amount deposit to admin.
     */
    public function store(Request $request)
    {
        $userId = auth('sanctum')->id() ?: auth()->id();

        $data = $request->validate([
            'amount'         => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'string', 'max:50'],
            'deposit_date'   => ['nullable', 'date'],
            'txn_id'         => ['nullable', 'string', 'max:100'],
            'note'           => ['nullable', 'string', 'max:255'],
            'attachment'     => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt', 'max:10240'],
        ]);

        $availableCash = SaleDeposit::availableCashForUser((int) $userId);
        if ((float) $data['amount'] > $availableCash) {
            return response()->json([
                'success' => false,
                'message' => 'Deposit amount cannot exceed available spot sale cash (' . number_format($availableCash, 2) . ' BDT).',
                'errors'  => [
                    'amount' => ['Deposit amount cannot exceed available spot sale cash (' . number_format($availableCash, 2) . ' BDT).'],
                ],
            ], 422);
        }

        $depositDate = !empty($data['deposit_date'])
            ? Carbon::parse($data['deposit_date'])->toDateString()
            : Carbon::today()->toDateString();

        // Deposits submitted from MR mobile app are set to 'pending' by default for admin approval
        $deposit = SaleDeposit::create([
            'user_id'        => $userId,
            'amount'         => (float) $data['amount'],
            'payment_method' => $data['payment_method'],
            'deposit_date'   => $depositDate,
            'txn_id'         => $data['txn_id'] ?? null,
            'note'           => $data['note'] ?? null,
            'attachment'     => $request->hasFile('attachment') ? uploadFile($request->file('attachment'), 'sale_deposit/attachments') : null,
            'status'         => 'pending',
        ]);

        \App\Services\NotificationService::notifyAdmins(
            'New Sale Deposit',
            trim(($request->user()?->name ?: 'MR') . ' submitted a sale deposit of ' . number_format((float) $deposit->amount, 2) . ' BDT.'),
            'sale_deposit',
            (int) $deposit->id,
            route('sale-deposits.index')
        );

        return response()->json([
            'success' => true,
            'message' => 'Deposit request submitted successfully. Pending admin approval.',
            'data'    => $deposit,
        ], 201);
    }
}
