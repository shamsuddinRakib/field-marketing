<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\backend\CurrentFund;
use App\Models\backend\FundTransferLedger;
use App\Models\backend\MarketingRepresentative;
use App\Models\backend\SaleDeposit;
use App\Models\backend\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleAmountDepositController extends Controller
{
    /**
     * Display the Sale Amount Deposit listing page.
     */
    public function index()
    {
        $totalApproved = (float) SaleDeposit::where('status', 'approved')->sum('amount');
        $totalPending  = (float) SaleDeposit::where('status', 'pending')->sum('amount');
        $todayApproved = (float) SaleDeposit::where('status', 'approved')->whereDate('deposit_date', today())->sum('amount');
        $depositCount  = SaleDeposit::where('status', 'approved')->count();

        return view('backend.modules.sale_deposit.index', compact(
            'totalApproved',
            'totalPending',
            'todayApproved',
            'depositCount'
        ));
    }

    /**
     * DataTable AJAX provider for Sale Amount Deposits.
     */
    public function listAjax(Request $request)
    {
        $draw      = (int) $request->input('draw');
        $start     = (int) $request->input('start', 0);
        $length    = (int) $request->input('length', 10);
        $orderDir  = strtolower($request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $searchVal = trim($request->input('search.value', ''));

        $base = SaleDeposit::query()
            ->with([
                'user:id,name,phone',
                'representative:id,user_id,employee_id',
            ]);

        $total = (clone $base)->count();

        if ($searchVal !== '') {
            $base->where(function ($q) use ($searchVal) {
                $q->where('note', 'like', "%{$searchVal}%")
                  ->orWhere('txn_id', 'like', "%{$searchVal}%")
                  ->orWhere('payment_method', 'like', "%{$searchVal}%")
                  ->orWhere('id', $searchVal)
                  ->orWhereHas('user', function ($u) use ($searchVal) {
                      $u->where('name', 'like', "%{$searchVal}%")
                        ->orWhere('phone', 'like', "%{$searchVal}%");
                  })
                  ->orWhereHas('representative', function ($mr) use ($searchVal) {
                      $mr->where('employee_id', 'like', "%{$searchVal}%");
                  });
            });
        }

        $filtered = (clone $base)->count();

        $rows = $base->orderBy('id', $orderDir)
            ->skip($start)
            ->take($length)
            ->get();

        $data = [];
        foreach ($rows as $d) {
            $repName = e($d->user?->name ?? ('User #' . $d->user_id));
            $empId   = $d->representative?->employee_id;
            $phone   = $d->user?->phone;

            $repCol = '<div>' .
                '<strong class="d-block">' . $repName . '</strong>' .
                '<div class="text-xs text-secondary-light d-flex align-items-center gap-2 mt-1">' .
                    ($phone ? '<span><iconify-icon icon="solar:phone-outline"></iconify-icon> ' . e($phone) . '</span>' : '') .
                    ($empId ? '<span class="badge bg-primary-50 text-primary-600 text-xs px-6 py-2 radius-4">' . e($empId) . '</span>' : '') .
                '</div>' .
            '</div>';

            $amountCol = '<strong class="text-success-main fs-6">৳ ' . number_format($d->amount, 2) . '</strong>';

            $methodBadge = match (strtolower((string) $d->payment_method)) {
                'cash'   => '<span class="badge bg-success-50 text-success-600 text-xs px-8 py-3 radius-4">Cash</span>',
                'bank'   => '<span class="badge bg-info-50 text-info-600 text-xs px-8 py-3 radius-4">Bank Transfer</span>',
                'bkash'  => '<span class="badge bg-danger-50 text-danger-600 text-xs px-8 py-3 radius-4">bKash</span>',
                'nagad'  => '<span class="badge bg-warning-50 text-warning-600 text-xs px-8 py-3 radius-4">Nagad</span>',
                'rocket' => '<span class="badge bg-lilac-50 text-lilac-600 text-xs px-8 py-3 radius-4">Rocket</span>',
                default  => '<span class="badge bg-light text-secondary text-xs px-8 py-3 radius-4">' . e(ucfirst($d->payment_method)) . '</span>',
            };

            $dateCol = $d->deposit_date ? Carbon::parse($d->deposit_date)->format('d M Y') : '—';
            $txnCol  = $d->txn_id ? '<span class="text-xs font-monospace">' . e($d->txn_id) . '</span>' : '—';
            $attachmentCol = !empty($d->attachment)
                ? '<a href="' . e(asset($d->attachment)) . '" target="_blank" class="btn btn-sm btn-outline-primary px-10 py-4 radius-4 d-inline-flex align-items-center gap-1"><iconify-icon icon="mdi:paperclip"></iconify-icon> View</a>'
                : '<span class="text-muted">—</span>';
            $noteCol = $d->note ? '<span class="text-xs text-secondary">' . e($d->note) . '</span>' : '—';

            $statusBadge = match ($d->status) {
                'approved' => '<span class="badge text-xs fw-semibold bg-success-600 px-12 py-6 radius-4 text-white">Approved</span>',
                'pending'  => '<span class="badge text-xs fw-semibold bg-warning-600 px-12 py-6 radius-4 text-white">Pending</span>',
                'rejected' => '<span class="badge text-xs fw-semibold bg-danger-600 px-12 py-6 radius-4 text-white">Rejected</span>',
                default    => '<span class="badge text-xs fw-semibold bg-secondary px-12 py-6 radius-4 text-white">' . e(ucfirst($d->status)) . '</span>',
            };

            $statusClickable = '<a href="javascript:void(0)" class="AjaxModal" ' .
                'data-ajax-modal="' . route('sale-deposits.statusModal', $d->id) . '" ' .
                'data-size="md" ' .
                'data-onsuccess="SaleDepositIndex.onSaved" ' .
                'title="Change Deposit Status">' .
                $statusBadge .
            '</a>';

            $actions = '<div class="d-inline-flex justify-content-end gap-1 w-100">';
            if ($d->status === 'pending') {
                $actions .= '<a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-success-focus text-success-main AjaxModal" ' .
                    'data-ajax-modal="' . route('sale-deposits.edit', $d->id) . '" data-size="lg" title="Edit Deposit">' .
                    '<iconify-icon icon="lucide:edit"></iconify-icon>' .
                '</a>';
                $actions .= '<a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-danger-focus text-danger-main btn-deposit-delete" ' .
                    'data-id="' . $d->id . '" data-url="' . route('sale-deposits.destroy', $d->id) . '" title="Delete">' .
                    '<iconify-icon icon="mdi:delete"></iconify-icon>' .
                '</a>';
            } else {
                $actions .= '<span class="text-xs text-muted">Locked</span>';
            }
            $actions .= '</div>';

            $data[] = [
                $d->id,
                $repCol,
                $amountCol,
                $methodBadge,
                $txnCol,
                $dateCol,
                $attachmentCol,
                $noteCol,
                $statusClickable,
                $actions,
            ];
        }

        return response()->json([
            'draw'            => $draw,
            'recordsTotal'    => $total,
            'recordsFiltered' => $filtered,
            'data'            => $data,
        ]);
    }

    /**
     * Show modal to record a new Sale Amount Deposit.
     */
    public function createModal()
    {
        $today = Carbon::today()->toDateString();
        return view('backend.modules.sale_deposit.createModal', compact('today'));
    }

    /**
     * Store a new Sale Amount Deposit.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id'        => ['required', 'integer', 'exists:users,id'],
            'amount'         => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'string', 'max:50'],
            'deposit_date'   => ['nullable', 'date'],
            'txn_id'         => ['nullable', 'string', 'max:100'],
            'note'           => ['nullable', 'string', 'max:255'],
            'attachment'     => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt', 'max:10240'],
            'status'         => ['nullable', 'string', 'in:pending,approved'],
        ]);

        $availableCash = SaleDeposit::availableCashForUser((int) $data['user_id']);
        if ((float) $data['amount'] > $availableCash) {
            return response()->json([
                'ok'     => false,
                'msg'    => 'Deposit amount cannot exceed available spot sale cash (' . number_format($availableCash, 2) . ' BDT).',
                'errors' => [
                    'amount' => ['Deposit amount cannot exceed available spot sale cash (' . number_format($availableCash, 2) . ' BDT).'],
                ],
            ], 422);
        }

        $status = $data['status'] ?? 'approved';
        $depositDate = !empty($data['deposit_date']) ? Carbon::parse($data['deposit_date'])->toDateString() : Carbon::today()->toDateString();

        DB::beginTransaction();
        try {
            $deposit = SaleDeposit::create([
                'user_id'        => $data['user_id'],
                'amount'         => (float) $data['amount'],
                'payment_method' => $data['payment_method'],
                'deposit_date'   => $depositDate,
                'txn_id'         => $data['txn_id'] ?? null,
                'note'           => $data['note'] ?? null,
                'attachment'     => $request->hasFile('attachment') ? uploadFile($request->file('attachment'), 'sale_deposit/attachments') : null,
                'status'         => $status,
                'approved_by'    => $status === 'approved' ? (auth()->id() ?: 1) : null,
                'approved_at'    => $status === 'approved' ? now() : null,
            ]);

            // When approved directly: decrement MR CurrentFund and record FundTransferLedger OUT
            if ($status === 'approved') {
                $this->applyDepositFundDeduction($deposit);
            }

            DB::commit();

            return response()->json([
                'ok'  => true,
                'msg' => 'Sale amount deposit recorded successfully.',
                'id'  => $deposit->id,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'ok'  => false,
                'msg' => 'Failed to save deposit: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Status change modal.
     */
    public function statusModal(SaleDeposit $saleDeposit)
    {
        $saleDeposit->load(['user:id,name,phone', 'representative:id,user_id,employee_id']);
        return view('backend.modules.sale_deposit.statusModal', compact('saleDeposit'));
    }

    /**
     * Update deposit status (Approve / Reject).
     */
    public function updateStatus(Request $request, SaleDeposit $saleDeposit)
    {
        $data = $request->validate([
            'status' => ['required', 'string', 'in:pending,approved,rejected'],
        ]);

        $newStatus = $data['status'];
        $oldStatus = $saleDeposit->status;

        if ($newStatus === $oldStatus) {
            return response()->json(['ok' => true, 'msg' => 'Status unchanged.']);
        }

        if ($newStatus === 'approved' && $oldStatus !== 'approved') {
            $availableCash = SaleDeposit::availableCashForUser((int) $saleDeposit->user_id, (int) $saleDeposit->id);
            if ((float) $saleDeposit->amount > $availableCash) {
                return response()->json([
                    'ok'  => false,
                    'msg' => 'Cannot approve: deposit amount exceeds available spot sale cash (' . number_format($availableCash, 2) . ' BDT).',
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            if ($newStatus === 'approved' && $oldStatus !== 'approved') {
                $saleDeposit->status      = 'approved';
                $saleDeposit->approved_by = auth()->id() ?: 1;
                $saleDeposit->approved_at = now();
                $saleDeposit->save();

                $this->applyDepositFundDeduction($saleDeposit);
            } elseif ($oldStatus === 'approved' && $newStatus !== 'approved') {
                FundTransferLedger::create([
                    'ref_type'  => 'SaleDepositReversal',
                    'txn_id'    => $saleDeposit->txn_id ?: ('REV-' . $saleDeposit->id),
                    'amount'    => (float) $saleDeposit->amount,
                    'direction' => 'IN',
                    'note'      => 'Reversal of Sale Deposit #' . $saleDeposit->id,
                ]);

                $saleDeposit->status      = $newStatus;
                $saleDeposit->approved_by = null;
                $saleDeposit->approved_at = null;
                $saleDeposit->save();
            } else {
                $saleDeposit->status = $newStatus;
                $saleDeposit->save();
            }

            DB::commit();

            if ($saleDeposit->user_id && $oldStatus !== $newStatus && in_array($newStatus, ['approved', 'rejected'], true)) {
                \App\Services\NotificationService::notifyMr(
                    (int) $saleDeposit->user_id,
                    'Sale Deposit ' . ucfirst($newStatus),
                    'Your sale deposit #' . $saleDeposit->id . ' (' . number_format((float) $saleDeposit->amount, 2) . ' BDT) was ' . $newStatus . '.',
                    'sale_deposit',
                    (int) $saleDeposit->id,
                    null,
                    $newStatus === 'rejected' ? 'important' : 'normal'
                );
            }

            return response()->json([
                'ok'      => true,
                'success' => true,
                'msg'     => 'Deposit status updated to ' . ucfirst($newStatus),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'ok'  => false,
                'msg' => 'Failed to update status: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show modal to edit a pending deposit.
     */
    public function editModal(SaleDeposit $saleDeposit)
    {
        if ($saleDeposit->status === 'approved') {
            abort(403, 'Approved deposit cannot be edited.');
        }

        $saleDeposit->load('user:id,name');
        return view('backend.modules.sale_deposit.editModal', compact('saleDeposit'));
    }

    /**
     * Update pending deposit.
     */
    public function update(Request $request, SaleDeposit $saleDeposit)
    {
        if ($saleDeposit->status === 'approved') {
            return response()->json(['ok' => false, 'msg' => 'Approved deposit cannot be updated.'], 403);
        }

        $data = $request->validate([
            'user_id'        => ['required', 'integer', 'exists:users,id'],
            'amount'         => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'string', 'max:50'],
            'deposit_date'   => ['nullable', 'date'],
            'txn_id'         => ['nullable', 'string', 'max:100'],
            'note'           => ['nullable', 'string', 'max:255'],
            'attachment'     => [!empty($saleDeposit->attachment) ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt', 'max:10240'],
        ]);

        $availableCash = SaleDeposit::availableCashForUser((int) $data['user_id'], (int) $saleDeposit->id);
        if ((float) $data['amount'] > $availableCash) {
            return response()->json([
                'ok'     => false,
                'msg'    => 'Deposit amount cannot exceed available spot sale cash (' . number_format($availableCash, 2) . ' BDT).',
                'errors' => [
                    'amount' => ['Deposit amount cannot exceed available spot sale cash (' . number_format($availableCash, 2) . ' BDT).'],
                ],
            ], 422);
        }

        if ($request->hasFile('attachment')) {
            $data['attachment'] = uploadFile($request->file('attachment'), 'sale_deposit/attachments');
        } else {
            unset($data['attachment']);
        }

        $saleDeposit->update($data);

        return response()->json(['ok' => true, 'msg' => 'Deposit updated successfully.']);
    }

    /**
     * Delete pending deposit.
     */
    public function destroy(SaleDeposit $saleDeposit)
    {
        if ($saleDeposit->status === 'approved') {
            return response()->json(['ok' => false, 'msg' => 'Approved deposit cannot be deleted.'], 422);
        }

        $saleDeposit->delete();

        return response()->json(['ok' => true, 'msg' => 'Deposit record deleted successfully.']);
    }

    /**
     * Record deposit audit in FundTransferLedger.
     * Note: current_funds is reserved exclusively for Expense / Fund allowances.
     * Spot Sale cash is tracked via (Total Spot Sales - Total Approved Deposits).
     */
    private function applyDepositFundDeduction(SaleDeposit $deposit): void
    {
        $amount = (float) $deposit->amount;

        FundTransferLedger::create([
            'ref_type'  => 'SaleDeposit',
            'txn_id'    => $deposit->txn_id ?: ('DEP-' . $deposit->id),
            'amount'    => $amount,
            'direction' => 'OUT',
            'note'      => 'Sale amount deposit to admin #' . $deposit->id . ($deposit->note ? ': ' . $deposit->note : ''),
        ]);
    }
}
