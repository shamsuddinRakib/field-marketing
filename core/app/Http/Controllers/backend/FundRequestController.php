<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\backend\CurrentFund;
use App\Models\backend\FundDistribution;
use App\Models\backend\FundRequest;
use App\Models\backend\FundTransferLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FundRequestController extends Controller
{
       public function index()
    {
        return view('backend.modules.fund_request.index');
    }

    public function listAjax(Request $request)
    {
        $columns   = ['id', 'user_id',   'amount', 'note', 'status'];
        $draw      = (int) $request->input('draw');
        $start     = (int) $request->input('start', 0);
        $length    = (int) $request->input('length', 10);
        $orderIdx  = (int) $request->input('order.0.column', 0);
        $orderDir  = strtolower($request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $searchVal = trim($request->input('search.value', ''));

        $base = FundRequest::query()
            ->with('user:id,name')
            ->select(['id', 'user_id', 'amount', 'note', 'status', 'received_at', 'received_note']);

        $total = (clone $base)->count();

        if ($searchVal !== '') {
            $base->where(function ($q) use ($searchVal) {
                $q->where('note', 'like', "%{$searchVal}%")
                    ->orWhere('amount', 'like', "%{$searchVal}%")
                    ->orWhere('status', 'like', "%{$searchVal}%")
                    ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$searchVal}%"));
            });
        }

        $filtered = (clone $base)->count();

        $orderCol = $columns[$orderIdx] ?? 'id';

        $rows = $base->orderBy($orderCol, $orderDir)
            ->skip($start)->take($length)->get();

        $data = [];
        foreach ($rows as $b) {

            $nameCol = '<strong>' . e(optional($b->user)->name ?? '—') . '</strong>';
            $status  = trim((string) ($b->status ?? ''));
            $status  = $status !== '' ? strtolower($status) : 'pending';

            // $active = $b->is_active
            //     ? '<span class="badge text-sm fw-semibold bg-dark-success-gradient px-20 py-9 radius-4 text-white">Active</span>'
            //     : '<span class="badge text-sm fw-semibold bg-dark-warning-gradient px-20 py-9 radius-4 text-white">Inactive</span>';

            $actions = '<div class="d-inline-flex justify-content-end gap-1 w-100">
                <a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center
                    bg-success-focus text-success-main AjaxModal"
                    data-ajax-modal="' . route('fund-request.edit', $b->id) . '"
                    data-size="lg"
                    data-onsuccess="BranchesIndex.onSaved"
                    title="Edit">
                    <iconify-icon icon="lucide:edit"></iconify-icon>
                </a>
                <a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-danger-focus text-danger-main btn-branch-delete"
                    data-id="' . $b->id . '"
                    data-url="' . route('fund-request.destroy', $b->id) . '"
                    title="Delete">
                    <iconify-icon icon="mdi:delete"></iconify-icon>
                </a>
            </div>';

            $statusLabel = match ($status) {
                'received'  => '<span class="badge text-sm fw-semibold bg-success-600 px-20 py-9 radius-4 text-white d-inline-flex align-items-center gap-1"><iconify-icon icon="solar:check-circle-bold"></iconify-icon> Received</span>'
                    . ($b->received_at ? '<div class="text-muted small mt-1" style="font-size:11px;">' . \Illuminate\Support\Carbon::parse($b->received_at)->format('d M, h:i A') . '</div>' : ''),
                'pending'   => '<span class="badge text-sm fw-semibold bg-info-600 px-20 py-9 radius-4 text-white">Pending</span>',
                'confirmed' => '<span class="badge text-sm fw-semibold bg-lilac-600 px-20 py-9 radius-4 text-white">Confirmed</span>',
                'approved'  => '<span class="badge text-sm fw-semibold bg-primary-600 px-20 py-9 radius-4 text-white" title="Disbursed / Pending MR confirmation">Disbursed (Pending MR)</span>',
                'rejected'  => '<span class="badge text-sm fw-semibold bg-danger-600 px-20 py-9 radius-4 text-white">Rejected</span>',
                'cancelled' => '<span class="badge text-sm fw-semibold bg-danger-600 px-20 py-9 radius-4 text-white">Cancelled</span>',
                'returned'  => '<span class="badge text-sm fw-semibold bg-warning-600 px-20 py-9 radius-4 text-white">Returned</span>',
                'hold'      => '<span class="badge text-sm fw-semibold bg-warning-600 px-20 py-9 radius-4 text-white">Hold</span>',
                'void'      => '<span class="badge text-sm fw-semibold bg-danger-600 px-20 py-9 radius-4 text-white">Void</span>',
                default     => '<span class="badge text-sm fw-semibold bg-lilac-600 px-20 py-9 radius-4 text-white">' . e(ucfirst($status)) . '</span>',
            };

            $statusBadge = '<a href="javascript:void(0)" class="AjaxModal" 
                            data-ajax-modal="' . route('fund-request.statusModal', $b->id) . '" 
                            data-onsuccess="BranchesIndex.onSaved"
                            data-size="sm">' . $statusLabel . '</a>';


            $data[] = [
                $b->id,
                $nameCol,
                $b->amount,
                $b->note,
                $statusBadge,
                in_array($status, ['approved', 'received', 'rejected', 'cancelled', 'void'], true) ? 'N/A' : $actions,
            ];
        }

        return response()->json([
            'draw'                 => $draw,
            'iTotalRecords'        => $total,
            'iTotalDisplayRecords' => $filtered,
            'aaData'               => $data,
        ]);
    }

    public function createModal()
    {
        // @perm গার্ড চাইলে দিন
        return view('backend.modules.fund_request.create'); // partial only
    }

    public function store(Request $req)
    {
        $data = $req->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'amount'  => ['required', 'numeric', 'min:1'],
            'note'    => ['nullable', 'string', 'max:250'],
        ]);

        $data['status'] = 'pending';

        $fnd = FundRequest::create($data);
        if (!$fnd) {
            return response()->json(['ok' => false, 'msg' => 'Something went wrong']);
        }

        return response()->json(['ok' => true, 'msg' => 'Fund Requested successfully']);
    }

    public function editModal(Request $req, FundRequest $fundRequest)
    {
        return view('backend.modules.fund_request.edit', compact('fundRequest'));
    }

    public function update(FundRequest $fundRequest, Request $req)
    {
        if (($fundRequest->status ?: 'pending') !== 'pending') {
            return response()->json(['ok' => false, 'msg' => 'Only pending fund request can be updated.'], 422);
        }

        $data = $req->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'amount'  => ['required', 'numeric', 'min:1'],
            'note'    => ['nullable', 'string', 'max:250'],
        ]);

        if (empty($fundRequest->status)) {
            $data['status'] = 'pending';
        }

        $fundRequest->update($data);

        return response()->json(['ok' => true, 'msg' => 'Updated Successfully']);
    }


    public function destroy(FundRequest $fundRequest)
    {
        if (($fundRequest->status ?: 'pending') !== 'pending') {
            return response()->json(['ok' => false, 'msg' => 'Approved or processed record cannot be deleted.'], 422);
        }

        $fundRequest->delete();
        return response()->json(['ok' => true, 'msg' => 'Deleted Successfully']);
    }

    public function statusModal(FundRequest $fundRequest)
    {
        return view('backend.modules.fund_request.statusModal', compact('fundRequest'));
    }

    public function updateStatus(FundRequest $fundRequest, Request $req)
    {
        $validated = $req->validate([
            'status' => ['required', 'string', 'in:pending,approved,delivered,rejected,cancelled'],
        ]);

        $rawStatus = $validated['status'];
        $targetStatus = in_array($rawStatus, ['approved', 'delivered'], true) ? 'approved' : $rawStatus;
        $currentStatus = $fundRequest->status ?: 'pending';

        if (in_array($currentStatus, ['approved', 'received'], true)) {
            return response()->json(['ok' => false, 'msg' => 'Approved or Received record cannot be updated'], 422);
        }

        if ($targetStatus === 'pending') {
            if (empty($fundRequest->status)) {
                $fundRequest->status = 'pending';
                $fundRequest->save();
            }
            return response()->json(['ok' => true, 'msg' => 'Status is pending']);
        }

        if (in_array($targetStatus, ['rejected', 'cancelled'], true)) {
            $fundRequest->status = 'rejected';
            $fundRequest->save();
            return response()->json(['success' => true, 'ok' => true, 'msg' => 'Fund request has been rejected.']);
        }

        try {
            DB::transaction(function () use ($fundRequest) {
                // 1. Mark fund request as approved (requisition granted)
                $fundRequest->status = 'approved';
                $fundRequest->save();

                // 2. Queue into Fund Distribution with 'pending' status (waiting for actual disbursement)
                // Note: Money is NOT added to current_funds here! It will only be added once
                // Admin delivers/disburses the fund from Fund Distribution.
                $existingDist = FundDistribution::where('fund_request_id', $fundRequest->id)->first();
                if (!$existingDist) {
                    FundDistribution::create([
                        'user_id'         => $fundRequest->user_id,
                        'fund_request_id' => $fundRequest->id,
                        'amount'          => $fundRequest->amount,
                        'note'            => 'Requisition #' . $fundRequest->id . ($fundRequest->note ? ' (' . $fundRequest->note . ')' : ''),
                        'status'          => 'pending',
                    ]);
                }
            });

            return response()->json([
                'success' => true,
                'ok'      => true,
                'msg'     => 'Fund request approved and queued in Fund Distribution for disbursement.',
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'msg' => 'Something went wrong: ' . $e->getMessage()], 500);
        }
    }
}
