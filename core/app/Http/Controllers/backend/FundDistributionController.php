<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\backend\CurrentFund;
use App\Models\backend\FundDistribution;
use App\Models\backend\FundRequest;
use App\Models\backend\FundTransferLedger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FundDistributionController extends Controller
{
    public function index()
    {
        return view('backend.modules.fund_distribution.index');
    }

    public function listAjax(Request $request)
    {
        $columns   = ['id', 'user_id', 'amount', 'created_at', 'note', 'status'];
        $draw      = (int) $request->input('draw');
        $start     = (int) $request->input('start', 0);
        $length    = (int) $request->input('length', 10);
        $orderIdx  = (int) $request->input('order.0.column', 0);
        $orderDir  = strtolower($request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $searchVal = trim($request->input('search.value', ''));

        $base = FundDistribution::query()
            ->with('user:id,name')
            ->select(['id', 'user_id', 'fund_request_id', 'amount', 'created_at', 'note', 'status', 'received_at']);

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
            $nameCol = '<strong>' . e($b->user->name ?? '—') . '</strong>';
            $status  = trim((string) ($b->status ?? ''));
            $status  = $status !== '' ? strtolower($status) : 'pending';

            // $active = $b->is_active
            //     ? '<span class="badge text-sm fw-semibold bg-dark-success-gradient px-20 py-9 radius-4 text-white">Active</span>'
            //     : '<span class="badge text-sm fw-semibold bg-dark-warning-gradient px-20 py-9 radius-4 text-white">Inactive</span>';

            $actions = '<div class="d-inline-flex justify-content-end gap-1 w-100">
                <a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center
                    bg-success-focus text-success-main AjaxModal"
                    data-ajax-modal="' . route('fund-distribution.edit', $b->id) . '"
                    data-size="lg"
                    data-onsuccess="BranchesIndex.onSaved"
                    title="Edit">
                    <iconify-icon icon="lucide:edit"></iconify-icon>
                </a>
                <a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-danger-focus text-danger-main btn-branch-delete"
                    data-id="' . $b->id . '"
                    data-url="' . route('fund-distribution.destroy', $b->id) . '"
                    title="Delete">
                    <iconify-icon icon="mdi:delete"></iconify-icon>
                </a>
            </div>';

            $statusLabel = match ($status) {
                'pending'   => '<span class="badge text-sm fw-semibold bg-info-600 px-20 py-9 radius-4 text-white">Pending</span>',
                'confirmed' => '<span class="badge text-sm fw-semibold bg-lilac-600 px-20 py-9 radius-4 text-white">Confirmed</span>',
                'delivered' => '<span class="badge text-sm fw-semibold bg-success-600 px-20 py-9 radius-4 text-white">Delivered</span>'
                    . ($b->received_at ? '<div class="text-muted small mt-1" style="font-size:11px;">' . \Illuminate\Support\Carbon::parse($b->received_at)->format('d M, h:i A') . '</div>' : ''),
                'cancelled' => '<span class="badge text-sm fw-semibold bg-danger-600 px-20 py-9 radius-4 text-white">Cancelled</span>',
                'returned'  => '<span class="badge text-sm fw-semibold bg-warning-600 px-20 py-9 radius-4 text-white">Returned</span>',
                'hold'      => '<span class="badge text-sm fw-semibold bg-warning-600 px-20 py-9 radius-4 text-white">Hold</span>',
                'void'      => '<span class="badge text-sm fw-semibold bg-danger-600 px-20 py-9 radius-4 text-white">Void</span>',
                default     => '<span class="badge text-sm fw-semibold bg-lilac-600 px-20 py-9 radius-4 text-white">' . e(ucfirst($status)) . '</span>',
            };

            $statusBadge = '<a href="javascript:void(0)" class="AjaxModal" 
                            data-ajax-modal="' . route('fund-distribution.statusModal', $b->id) . '" 
                            data-onsuccess="BranchesIndex.onSaved"
                            data-size="sm">' . $statusLabel . '</a>';


            $noteText = e($b->note ?? '');
            if (!empty($b->fund_request_id)) {
                $noteText = '<span class="badge bg-primary text-white me-1"><i class="ri-git-pull-request-line me-1"></i>Req #' . $b->fund_request_id . '</span> ' . $noteText;
            }

            $data[] = [
                $b->id,
                $nameCol,

                $b->amount,
                Carbon::parse($b->created_at)->format('d F Y'),
                $noteText,
                $statusBadge,
                $status === 'delivered' ? 'N/A' : $actions,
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
        return view('backend.modules.fund_distribution.create'); // partial only
    }

    public function store(Request $req)
    {
        $data = $req->validate([
            'user_id'      => ['required', 'integer', 'exists:users,id'],
            'amount'     => ['required', 'numeric'],
            'note'     => ['nullable', 'string', 'max:250'],

        ]);

        $distribution = FundDistribution::create([
            'user_id' => $data['user_id'],
            'amount'  => $data['amount'],
            'note'    => $data['note'] ?? null,
            'status'  => 'pending',
        ]);


        return response()->json(['ok' => true, 'msg' => 'Fund distributed successfully']);
    }

    public function editModal(Request $req, FundDistribution $fundDistribution)
    {
        return view('backend.modules.fund_distribution.edit', compact('fundDistribution'));
    }

    public function update(FundDistribution $fundDistribution, Request $req)
    {
        $data = $req->validate([
            'user_id'      => ['required', 'integer', 'exists:users,id'],
            'amount'     => ['required', 'numeric'],
            'note'     => ['nullable', 'string', 'max:250'],

        ]);

        $fundDistribution->update($data);

        return response()->json(['ok' => true, 'msg' => 'Updated Successfully']);
    }


    public function destroy(FundDistribution $fundDistribution)
    {
        if (($fundDistribution->status ?: 'pending') === 'pending') {
            if (!empty($fundDistribution->fund_request_id)) {
                FundRequest::where('id', $fundDistribution->fund_request_id)
                    ->where('status', 'approved')
                    ->update(['status' => 'pending']);
            }
            $fundDistribution->delete();
            return response()->json(['ok' => true, 'msg' => 'Deleted Successfully']);
        }

        return response()->json(['ok' => false, 'msg' => 'Delivered record cannot be deleted.'], 422);
    }

    public function statusModal(FundDistribution $fundDistribution)
    {
        return view('backend.modules.fund_distribution.statusModal', compact('fundDistribution'));
    }


    public function updateStatus(FundDistribution $fundDistribution, Request $req)
    {
        $data = $req->validate([
            'status' => ['required', 'string', 'in:pending,delivered'],
        ]);

        $currentStatus = $fundDistribution->status ?: 'pending';

        if ($currentStatus === 'pending' && $data['status'] === 'pending') {
            if (empty($fundDistribution->status)) {
                $fundDistribution->status = 'pending';
                $fundDistribution->save();
            }
            return response()->json(['ok' => true, 'msg' => 'Updated Successfully']);
        }

        if ($currentStatus === 'delivered') {
            return response()->json(['ok' => false, 'msg' => 'Delivered record cannot be updated'], 422);
        }

        DB::beginTransaction();
        try {
            $stock = CurrentFund::where('user_id', $fundDistribution->user_id)
                ->first();

            if ($stock) {
                $stock->increment('balance', $fundDistribution->amount);
            } else {
                CurrentFund::create([
                    'user_id' => $fundDistribution->user_id,
                    'balance' => $fundDistribution->amount,
                ]);
            }

            $ledgerNote = $fundDistribution->note ?? '';
            if (!empty($fundDistribution->fund_request_id)) {
                $ledgerNote = 'Requisition #' . $fundDistribution->fund_request_id . ($ledgerNote ? ': ' . $ledgerNote : '');
            } else {
                $ledgerNote = 'Direct Distribution #' . $fundDistribution->id . ($ledgerNote ? ': ' . $ledgerNote : '');
            }

            FundTransferLedger::create([
                'ref_type'   => 'Distribution',
                'ref_id'     => $fundDistribution->id,
                'amount'     => $fundDistribution->amount,
                'direction'  => 'IN',
                'note'       => $ledgerNote,
            ]);

            $fundDistribution->status = 'delivered';
            $fundDistribution->received_at = now();
            $fundDistribution->save();

            if (!empty($fundDistribution->fund_request_id)) {
                FundRequest::where('id', $fundDistribution->fund_request_id)->update([
                    'status' => 'received',
                    'received_at' => now(),
                ]);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['ok' => false, 'msg' => 'Something went wrong: ' . $e->getMessage()], 500);
        }

        return response()->json(['success' => true, 'msg' => 'Fund delivered and balance added to representative']);
    }
}
