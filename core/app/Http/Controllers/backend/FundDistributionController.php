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
            ->with([
                'user:id,name',
                'library:id,library_name',
                'fundRequest:id,amount,received_amount,received_note,collection_type,library_id,collection_source',
            ])
            ->select([
                'id',
                'user_id',
                'fund_request_id',
                'amount',
                'received_amount',
                'collection_type',
                'library_id',
                'collection_source',
                'created_at',
                'note',
                'status',
                'received_at',
            ]);

        $total = (clone $base)->count();

        if ($searchVal !== '') {
            $base->where(function ($q) use ($searchVal) {
                $q->where('note', 'like', "%{$searchVal}%")
                    ->orWhere('amount', 'like', "%{$searchVal}%")
                    ->orWhere('status', 'like', "%{$searchVal}%")
                    ->orWhere('collection_source', 'like', "%{$searchVal}%")
                    ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$searchVal}%"))
                    ->orWhereHas('library', fn($l) => $l->where('library_name', 'like', "%{$searchVal}%"));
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

            $isReported = $b->isReportedByMr();
            $statusLabel = match ($status) {
                'pending'   => $isReported
                    ? '<span class="badge text-sm fw-semibold bg-warning-600 px-20 py-9 radius-4 text-white" title="MR reported receipt. Click to verify & confirm.">MR Reported (Confirm Now)</span>'
                        . ($b->received_at ? '<div class="text-muted small mt-1" style="font-size:11px;">Reported: ' . \Illuminate\Support\Carbon::parse($b->received_at)->format('d M, h:i A') . '</div>' : '')
                    : '<span class="badge text-sm fw-semibold bg-info-600 px-20 py-9 radius-4 text-white">Pending</span>',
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
                            data-size="lg">' . $statusLabel . '</a>';

            $targetAmount = (float) $b->amount;
            $amountCol = '<strong>' . number_format($targetAmount, 2) . '</strong>';
            if ($status === 'delivered' || $isReported) {
                $receivedAmount = $b->effectiveReceivedAmount();
                $shortAmount = max(0.0, round($targetAmount - $receivedAmount, 2));
                $extraAmount = max(0.0, round($receivedAmount - $targetAmount, 2));
                if ($status === 'delivered') {
                    $amountCol .= '<div class="small text-success fw-semibold mt-1">Received: ' . number_format($receivedAmount, 2) . '</div>';
                } else {
                    $amountCol .= '<div class="small text-warning-main fw-semibold mt-1">MR Claimed: ' . number_format($receivedAmount, 2) . '</div>';
                }
                if ($shortAmount > 0) {
                    $amountCol .= '<div class="small text-danger fw-semibold">Short: ' . number_format($shortAmount, 2) . '</div>';
                } elseif ($extraAmount > 0) {
                    $amountCol .= '<div class="small text-primary fw-semibold">Extra: +' . number_format($extraAmount, 2) . '</div>';
                }
            }

            $noteText = e($b->note ?? '');
            if (!empty($b->fund_request_id)) {
                $noteText = '<span class="badge bg-primary text-white me-1"><i class="ri-git-pull-request-line me-1"></i>Req #' . $b->fund_request_id . '</span> ' . $noteText;
            }
            $sourceDisplay = $b->resolvedSourceDisplay();
            if ($sourceDisplay) {
                $noteText .= '<div class="mt-1"><span class="badge bg-info-focus text-info-main px-8 py-2 radius-4" style="font-size:11px;">Source: ' . e($sourceDisplay) . '</span></div>';
            }
            if (!empty($b->fundRequest?->received_note)) {
                $noteText .= '<div class="small text-muted mt-1">MR Note: ' . e($b->fundRequest->received_note) . '</div>';
            }

            $data[] = [
                $b->id,
                $nameCol,
                $amountCol,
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

    protected function normalizeSourceFields(array $data): array
    {
        $collectionType = !empty($data['collection_type']) ? trim((string) $data['collection_type']) : null;
        $libraryId = $collectionType === 'library' ? ($data['library_id'] ?? null) : null;
        $collectionSource = trim((string) ($data['collection_source'] ?? ''));

        return [
            'collection_type'   => $collectionType,
            'library_id'        => $libraryId,
            'collection_source' => $collectionSource !== '' ? $collectionSource : null,
        ];
    }

    public function store(Request $req)
    {
        $data = $req->validate([
            'user_id'           => ['required', 'integer', 'exists:users,id'],
            'amount'            => ['required', 'numeric', 'min:1'],
            'note'              => ['nullable', 'string', 'max:250'],
            'collection_type'   => ['nullable', 'string', 'in:' . implode(',', array_keys(FundDistribution::COLLECTION_TYPES))],
            'library_id'        => ['nullable', 'integer', 'exists:libraries,id'],
            'collection_source' => ['nullable', 'string', 'max:250'],
        ]);

        $source = $this->normalizeSourceFields($data);
        if ($source['collection_type'] === 'library' && empty($source['library_id']) && empty($source['collection_source'])) {
            return response()->json([
                'ok'  => false,
                'msg' => 'Please select a library or enter the library details.',
            ], 422);
        }

        FundDistribution::create([
            'user_id'           => $data['user_id'],
            'amount'            => $data['amount'],
            'collection_type'   => $source['collection_type'],
            'library_id'        => $source['library_id'],
            'collection_source' => $source['collection_source'],
            'note'              => $data['note'] ?? null,
            'status'            => 'pending',
        ]);

        return response()->json(['ok' => true, 'msg' => 'Fund distributed successfully']);
    }

    public function editModal(Request $req, FundDistribution $fundDistribution)
    {
        $fundDistribution->load(['user:id,name', 'library:id,library_name']);
        return view('backend.modules.fund_distribution.edit', compact('fundDistribution'));
    }

    public function update(FundDistribution $fundDistribution, Request $req)
    {
        if (($fundDistribution->status ?: 'pending') === 'delivered') {
            return response()->json(['ok' => false, 'msg' => 'Delivered record cannot be updated.'], 422);
        }

        $data = $req->validate([
            'user_id'           => ['required', 'integer', 'exists:users,id'],
            'amount'            => ['required', 'numeric', 'min:1'],
            'note'              => ['nullable', 'string', 'max:250'],
            'collection_type'   => ['nullable', 'string', 'in:' . implode(',', array_keys(FundDistribution::COLLECTION_TYPES))],
            'library_id'        => ['nullable', 'integer', 'exists:libraries,id'],
            'collection_source' => ['nullable', 'string', 'max:250'],
        ]);

        $source = $this->normalizeSourceFields($data);
        if ($source['collection_type'] === 'library' && empty($source['library_id']) && empty($source['collection_source'])) {
            return response()->json([
                'ok'  => false,
                'msg' => 'Please select a library or enter the library details.',
            ], 422);
        }

        $fundDistribution->update([
            'user_id'           => $data['user_id'],
            'amount'            => $data['amount'],
            'note'              => $data['note'] ?? null,
            'collection_type'   => $source['collection_type'],
            'library_id'        => $source['library_id'],
            'collection_source' => $source['collection_source'],
        ]);

        if (!empty($fundDistribution->fund_request_id)) {
            FundRequest::where('id', $fundDistribution->fund_request_id)
                ->where('status', 'approved')
                ->update($source);
        }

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
        $fundDistribution->load([
            'user:id,name',
            'library:id,library_name',
            'fundRequest:id,amount,received_amount,received_note,collection_type,library_id,collection_source',
        ]);
        return view('backend.modules.fund_distribution.statusModal', compact('fundDistribution'));
    }


    public function updateStatus(FundDistribution $fundDistribution, Request $req)
    {
        $data = $req->validate([
            'status'            => ['required', 'string', 'in:pending,delivered'],
            'received_amount'   => ['nullable', 'numeric', 'min:0.01'],
            'received_note'     => ['nullable', 'string', 'max:500'],
            'collection_type'   => ['nullable', 'string', 'in:' . implode(',', array_keys(FundDistribution::COLLECTION_TYPES))],
            'library_id'        => ['nullable', 'integer', 'exists:libraries,id'],
            'collection_source' => ['nullable', 'string', 'max:250'],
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

        $hasSourceInput = array_key_exists('collection_type', $data)
            || array_key_exists('library_id', $data)
            || array_key_exists('collection_source', $data);
        $source = $hasSourceInput ? $this->normalizeSourceFields($data) : null;

        if ($source !== null && $source['collection_type'] === 'library' && empty($source['library_id']) && empty($source['collection_source'])) {
            return response()->json([
                'ok'  => false,
                'msg' => 'Please select a library or enter the library details.',
            ], 422);
        }

        $receivedNote = trim((string) ($data['received_note'] ?? ''));

        DB::beginTransaction();
        try {
            $dist = FundDistribution::with('library:id,library_name')
                ->where('id', $fundDistribution->id)
                ->lockForUpdate()
                ->first();

            if (!$dist || $dist->status === 'delivered') {
                DB::rollBack();
                return response()->json(['ok' => false, 'msg' => 'Delivered record cannot be updated'], 422);
            }

            if ($source !== null) {
                $dist->collection_type = $source['collection_type'];
                $dist->library_id = $source['library_id'];
                $dist->collection_source = $source['collection_source'];
                $dist->load('library:id,library_name');
            }

            $targetAmount = (float) $dist->amount;
            $mrReportedAmount = !is_null($dist->received_amount) ? (float) $dist->received_amount : null;
            $actualAmount = (isset($data['received_amount']) && $data['received_amount'] !== null && $data['received_amount'] !== '')
                ? round((float) $data['received_amount'], 2)
                : ($mrReportedAmount ?? $targetAmount);

            if ($actualAmount > $targetAmount) {
                DB::rollBack();
                return response()->json([
                    'ok'  => false,
                    'msg' => 'Confirmed amount cannot exceed the requested/target amount (' . number_format($targetAmount, 2) . ').',
                ], 422);
            }

            $shortAmount = max(0.0, round($targetAmount - $actualAmount, 2));
            $extraAmount = max(0.0, round($actualAmount - $targetAmount, 2));
            $now = now();

            $stock = CurrentFund::where('user_id', $dist->user_id)
                ->lockForUpdate()
                ->first();

            if ($stock) {
                $stock->increment('balance', $actualAmount);
            } else {
                CurrentFund::create([
                    'user_id' => $dist->user_id,
                    'balance' => $actualAmount,
                ]);
            }

            $baseNote = $dist->note ?? '';
            $sourceDisplay = $dist->resolvedSourceDisplay();
            if (!empty($dist->fund_request_id)) {
                $ledgerNote = 'Requisition #' . $dist->fund_request_id . ($baseNote ? ': ' . $baseNote : '');
            } else {
                $ledgerNote = 'Direct Distribution #' . $dist->id . ($baseNote ? ': ' . $baseNote : '');
            }
            if ($sourceDisplay) {
                $ledgerNote .= " [{$sourceDisplay}]";
            }
            if ($shortAmount > 0) {
                $ledgerNote .= " (Target: {$targetAmount}, Received: {$actualAmount}, Short: {$shortAmount})";
            } elseif ($extraAmount > 0) {
                $ledgerNote .= " (Target: {$targetAmount}, Received: {$actualAmount}, Extra: +{$extraAmount})";
            }
            if ($mrReportedAmount !== null && abs($mrReportedAmount - $actualAmount) >= 0.01) {
                $ledgerNote .= " [MR Claimed: {$mrReportedAmount}]";
            }
            if ($receivedNote !== '') {
                $ledgerNote .= " ({$receivedNote})";
            }

            FundTransferLedger::create([
                'ref_type'   => 'Distribution',
                'ref_id'     => $dist->id,
                'amount'     => $actualAmount,
                'direction'  => 'IN',
                'note'       => $ledgerNote,
            ]);

            $dist->status = 'delivered';
            $dist->received_amount = $actualAmount;
            $dist->received_at = $now;
            $dist->save();

            if (!empty($dist->fund_request_id)) {
                $reqUpdate = [
                    'status'          => 'received',
                    'received_amount' => $actualAmount,
                    'received_at'     => $now,
                ];
                if ($source !== null) {
                    $reqUpdate['collection_type'] = $source['collection_type'];
                    $reqUpdate['library_id'] = $source['library_id'];
                    $reqUpdate['collection_source'] = $source['collection_source'];
                }
                if ($receivedNote !== '') {
                    $reqUpdate['received_note'] = $receivedNote;
                }
                FundRequest::where('id', $dist->fund_request_id)->update($reqUpdate);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['ok' => false, 'msg' => 'Something went wrong: ' . $e->getMessage()], 500);
        }

        return response()->json([
            'ok'              => true,
            'success'         => true,
            'received_amount' => $actualAmount ?? (float) $fundDistribution->amount,
            'msg'             => 'Fund delivered and actual received balance added to representative',
        ]);
    }
}
