<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\backend\CurrentFund;
use App\Models\backend\FundDistribution;
use App\Models\backend\FundRequest;
use App\Models\backend\FundTransferLedger;
use App\Models\backend\MarketingRepresentative;
use App\Models\backend\Upazila;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
            ->with([
                'user:id,name,phone',
                'upazila:id,upazila_name',
                'district:district_id,district_name',
                'division:id,name,bn_name',
                'library:id,library_name',
                'fundDistribution.library:id,library_name',
            ])
            ->select([
                'id',
                'user_id',
                'phone',
                'upazila_id',
                'district_id',
                'division_id',
                'amount',
                'received_amount',
                'collection_type',
                'library_id',
                'collection_source',
                'note',
                'status',
                'received_at',
                'received_note',
            ]);

        $total = (clone $base)->count();

            if ($searchVal !== '') {
            $base->where(function ($q) use ($searchVal) {
                $q->where('note', 'like', "%{$searchVal}%")
                    ->orWhere('phone', 'like', "%{$searchVal}%")
                    ->orWhere('amount', 'like', "%{$searchVal}%")
                    ->orWhere('status', 'like', "%{$searchVal}%")
                    ->orWhere('collection_source', 'like', "%{$searchVal}%")
                    ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$searchVal}%"))
                    ->orWhereHas('upazila', fn($up) => $up->where('upazila_name', 'like', "%{$searchVal}%"))
                    ->orWhereHas('district', fn($d) => $d->where('district_name', 'like', "%{$searchVal}%"))
                    ->orWhereHas('library', fn($l) => $l->where('library_name', 'like', "%{$searchVal}%"));
            });
        }

        $filtered = (clone $base)->count();

        $orderCol = $columns[$orderIdx] ?? 'id';

        $rows = $base->orderBy($orderCol, $orderDir)
            ->skip($start)->take($length)->get();

        $data = [];
        foreach ($rows as $b) {

            $repSubParts = array_filter([
                $b->phone ?: ($b->user?->phone ?: null),
                implode(', ', array_filter([$b->upazila?->upazila_name ?? null, $b->district?->district_name ?? null])),
            ]);
            $nameCol = '<strong>' . e(optional($b->user)->name ?? '—') . '</strong>';
            if (!empty($repSubParts)) {
                $nameCol .= '<div class="text-xs text-secondary-light">' . e(implode(' • ', $repSubParts)) . '</div>';
            }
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

            $isReported = $b->isReportedByMr();
            $reportedAt = $b->received_at ?? $b->fundDistribution?->received_at;

            $statusLabel = match ($status) {
                'received'  => '<span class="badge text-sm fw-semibold bg-success-600 px-20 py-9 radius-4 text-white d-inline-flex align-items-center gap-1"><iconify-icon icon="solar:check-circle-bold"></iconify-icon> Received</span>'
                    . ($reportedAt ? '<div class="text-muted small mt-1" style="font-size:11px;">' . \Illuminate\Support\Carbon::parse($reportedAt)->format('d M, h:i A') . '</div>' : ''),
                'pending'   => '<span class="badge text-sm fw-semibold bg-info-600 px-20 py-9 radius-4 text-white">Pending</span>',
                'confirmed' => '<span class="badge text-sm fw-semibold bg-lilac-600 px-20 py-9 radius-4 text-white">Confirmed</span>',
                'approved'  => ($b->fundDistribution?->status === 'delivered')
                    ? '<span class="badge text-sm fw-semibold bg-primary-600 px-20 py-9 radius-4 text-white" title="Approved & Delivered to MR balance (Waiting MR confirmation)">Approved (Waiting MR)</span>'
                    : ($isReported
                        ? '<span class="badge text-sm fw-semibold bg-warning-600 px-20 py-9 radius-4 text-white" title="MR reported received amount. Confirm from Fund Distribution.">MR Reported (Pending Admin)</span>'
                            . ($reportedAt ? '<div class="text-muted small mt-1" style="font-size:11px;">Reported: ' . \Illuminate\Support\Carbon::parse($reportedAt)->format('d M, h:i A') . '</div>' : '')
                        : '<span class="badge text-sm fw-semibold bg-primary-600 px-20 py-9 radius-4 text-white" title="Approved / Waiting for MR receipt report">Approved (Pending MR)</span>'),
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
                            data-size="md">' . $statusLabel . '</a>';

            $requestedAmount = (float) $b->amount;
            $amountCol = '<strong>' . number_format($requestedAmount, 2) . '</strong>';
            if ($status === 'received' || $isReported) {
                $receivedAmount = (float) ($b->received_amount ?? $b->fundDistribution?->received_amount ?? $b->effectiveReceivedAmount());
                $shortAmount = max(0.0, round($requestedAmount - $receivedAmount, 2));
                $extraAmount = max(0.0, round($receivedAmount - $requestedAmount, 2));
                if ($status === 'received') {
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

            $sourceDisplay = $b->resolvedSourceDisplay();
            $noteCol = e($b->note ?: '—');
            if ($sourceDisplay) {
                $noteCol .= '<div class="mt-1"><span class="badge bg-info-focus text-info-main px-8 py-2 radius-4" style="font-size:11px;">Source: ' . e($sourceDisplay) . '</span></div>';
            }
            if (!empty($b->received_note)) {
                $noteCol .= '<div class="small text-muted mt-1">MR Note: ' . e($b->received_note) . '</div>';
            }

            $data[] = [
                $b->id,
                $nameCol,
                $amountCol,
                $noteCol,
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
        $userRep = auth()->user()?->representative
            ?? MarketingRepresentative::where('user_id', auth()->id())->first();

        $repDefaults = $userRep ? $this->resolveMrDefaults($userRep) : null;

        return view('backend.modules.fund_request.create', compact('userRep', 'repDefaults'));
    }

    public function store(Request $req)
    {
        $data = $this->validatedFundRequest($req);
        $data['status'] = 'pending';

        $fnd = FundRequest::create($data);
        if (!$fnd) {
            return response()->json(['ok' => false, 'msg' => 'Something went wrong']);
        }

        return response()->json(['ok' => true, 'msg' => 'Fund Requested successfully']);
    }

    public function editModal(Request $req, FundRequest $fundRequest)
    {
        $fundRequest->load(['user:id,name,phone', 'upazila', 'district', 'division']);
        return view('backend.modules.fund_request.edit', compact('fundRequest'));
    }

    public function update(FundRequest $fundRequest, Request $req)
    {
        if (($fundRequest->status ?: 'pending') !== 'pending') {
            return response()->json(['ok' => false, 'msg' => 'Only pending fund request can be updated.'], 422);
        }

        $data = $this->validatedFundRequest($req);
        if (empty($fundRequest->status)) {
            $data['status'] = 'pending';
        }

        $fundRequest->update($data);

        return response()->json(['ok' => true, 'msg' => 'Updated Successfully']);
    }

    public function representativesSelect2(Request $request)
    {
        $term = trim($request->input('q', ''));

        $representatives = MarketingRepresentative::with([
            'user:id,name,phone',
            'upazila.upazila_district.district_division',
            'district.district_division',
            'division',
            'territories.upazila.upazila_district.district_division',
            'territories.district.district_division',
            'territories.division',
        ])
            ->whereNotNull('user_id')
            ->when($term !== '', function ($query) use ($term) {
                $query->where('employee_id', 'like', "%{$term}%")
                    ->orWhereHas('user', function ($q) use ($term) {
                        $q->where('name', 'like', "%{$term}%")
                            ->orWhere('phone', 'like', "%{$term}%");
                    });
            })
            ->orderBy('id', 'desc')
            ->limit(30)
            ->get();

        return response()->json([
            'results' => $representatives->map(function ($representative) {
                $name = $representative->user?->name ?? 'Representative';
                $label = $name . ($representative->employee_id ? " ({$representative->employee_id})" : '');
                $defaults = $this->resolveMrDefaults($representative);

                return array_merge([
                    'id'   => $representative->user_id,
                    'text' => $label,
                ], $defaults);
            })->values(),
        ]);
    }

    public function upazilasSelect2(Request $request)
    {
        $userId = (int) $request->input('user_id');
        $term = trim((string) $request->input('q', ''));

        if ($userId <= 0) {
            return response()->json(['results' => []]);
        }

        $mr = MarketingRepresentative::with([
            'upazila.upazila_district.district_division',
            'territories.upazila.upazila_district.district_division',
        ])->where('user_id', $userId)->first();

        if (!$mr) {
            return response()->json(['results' => []]);
        }

        $assignedIds = $this->resolveMrAssignedUpazilaIds($mr);
        if (empty($assignedIds)) {
            return response()->json(['results' => []]);
        }

        $upazilas = Upazila::with('upazila_district.district_division')
            ->whereIn('id', $assignedIds)
            ->when($term !== '', fn ($q) => $q->where('upazila_name', 'like', "%{$term}%"))
            ->orderBy('upazila_name')
            ->limit(50)
            ->get();

        return response()->json([
            'results' => $upazilas->map(function (Upazila $upz) {
                $district = $upz->upazila_district;
                $division = $district?->district_division;
                return [
                    'id'            => $upz->id,
                    'text'          => $upz->upazila_name . ($district ? ' (' . $district->district_name . ')' : ''),
                    'upazila_name'  => $upz->upazila_name,
                    'district_id'   => $district?->district_id,
                    'district_name' => $district?->district_name ?? '',
                    'division_id'   => $division?->id,
                    'division_name' => $division?->name ?? ($division?->bn_name ?? ''),
                ];
            })->values(),
        ]);
    }

    private function resolveMrAssignedUpazilaIds(MarketingRepresentative $mr): array
    {
        $upazilaIds = $mr->territories->pluck('upazila_id')->filter()->all();
        if ($mr->upazila_id) {
            $upazilaIds[] = $mr->upazila_id;
        }

        return array_values(array_unique(array_map('intval', array_filter($upazilaIds))));
    }

    private function resolveMrDefaults(MarketingRepresentative $mr): array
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

        $assignedUpazilaIds = $this->resolveMrAssignedUpazilaIds($mr);
        $assignedCount = count($assignedUpazilaIds);

        // Auto-select location only when the MR has a single assigned upazila;
        // when multiple upazilas are assigned, let the user pick from the scoped dropdown.
        $singleUpazilaId = $assignedCount === 1 ? $assignedUpazilaIds[0] : null;
        $upazila = null;
        $district = null;
        $division = null;

        if ($singleUpazilaId) {
            $upazila = ($mr->upazila && (int) $mr->upazila->id === $singleUpazilaId)
                ? $mr->upazila
                : ($mr->territories->firstWhere('upazila_id', $singleUpazilaId)?->upazila ?? Upazila::with('upazila_district.district_division')->find($singleUpazilaId));
            $district = $upazila?->upazila_district ?? $mr->district;
            $division = $district?->district_division ?? $mr->division;
        }

        return [
            'phone'                  => $mr->user?->phone ?: ($mr->mobile ?: ''),
            'assigned_upazila_count' => $assignedCount,
            'upazila_id'             => $upazila?->id,
            'upazila_name'           => $upazila?->upazila_name ?? '',
            'district_id'            => $district?->district_id,
            'district_name'          => $district?->district_name ?? '',
            'division_id'            => $division?->id,
            'division_name'          => $division?->name ?? ($division?->bn_name ?? ''),
        ];
    }

    private function validatedFundRequest(Request $req): array
    {
        $data = $req->validate([
            'user_id'     => ['required', 'integer', 'exists:users,id'],
            'phone'       => ['nullable', 'string', 'max:50'],
            'upazila_id'  => ['nullable', 'integer', Rule::exists('upazilas', 'id')],
            'district_id' => ['nullable', 'integer', Rule::exists('districts', 'district_id')],
            'division_id' => ['nullable', 'integer', Rule::exists('divisions', 'id')],
            'amount'      => ['required', 'numeric', 'min:1'],
            'note'        => ['nullable', 'string', 'max:250'],
        ]);

        if (!empty($data['upazila_id']) && (empty($data['district_id']) || empty($data['division_id']))) {
            $upz = Upazila::with('upazila_district.district_division')->find((int) $data['upazila_id']);
            if ($upz) {
                $data['district_id'] = $data['district_id'] ?? $upz->upazila_district?->district_id;
                $data['division_id'] = $data['division_id'] ?? $upz->upazila_district?->district_division_id;
            }
        }

        $mr = MarketingRepresentative::where('user_id', (int) $data['user_id'])->first();
        if ($mr) {
            $assignedUpazilaIds = $this->resolveMrAssignedUpazilaIds($mr);
            if (!empty($data['upazila_id']) && !in_array((int) $data['upazila_id'], $assignedUpazilaIds, true)) {
                throw ValidationException::withMessages([
                    'upazila_id' => ['Selected upazila does not belong to this representative\'s assigned territories.'],
                ]);
            }

            $defaults = $this->resolveMrDefaults($mr);
            $data['phone']       = !empty(trim((string) ($data['phone'] ?? ''))) ? trim((string) $data['phone']) : ($defaults['phone'] ?: null);
            $data['upazila_id']  = $data['upazila_id'] ?? $defaults['upazila_id'];
            $data['district_id'] = $data['district_id'] ?? $defaults['district_id'];
            $data['division_id'] = $data['division_id'] ?? $defaults['division_id'];
        } else {
            $data['phone'] = !empty(trim((string) ($data['phone'] ?? ''))) ? trim((string) $data['phone']) : null;
        }

        $data['note'] = $data['note'] ?? '';

        return $data;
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
        $fundRequest->load(['user:id,name', 'library:id,library_name', 'fundDistribution.library:id,library_name']);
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

            if ($fundRequest->user_id) {
                \App\Services\NotificationService::notifyMr(
                    (int) $fundRequest->user_id,
                    'Fund Request Rejected',
                    'Your fund request #' . $fundRequest->id . ' (' . number_format((float) $fundRequest->amount, 2) . ' BDT) was rejected.',
                    'fund_request',
                    (int) $fundRequest->id,
                    null,
                    'important'
                );
            }

            return response()->json(['success' => true, 'ok' => true, 'msg' => 'Fund request has been rejected.']);
        }

        try {
            DB::transaction(function () use ($fundRequest) {
                $now = now();
                $requestedAmount = round((float) $fundRequest->amount, 2);

                // 1. Mark fund request as approved (waiting for MR receipt confirmation)
                $fundRequest->status = 'approved';
                $fundRequest->save();

                // 2. Immediately create delivered FundDistribution & credit CurrentFund + Ledger
                $existingDist = FundDistribution::where('fund_request_id', $fundRequest->id)->lockForUpdate()->first();
                if (!$existingDist) {
                    $dist = FundDistribution::create([
                        'user_id'         => $fundRequest->user_id,
                        'fund_request_id' => $fundRequest->id,
                        'amount'          => $requestedAmount,
                        'received_amount' => $requestedAmount,
                        'received_at'     => $now,
                        'note'            => 'Requisition #' . $fundRequest->id . ($fundRequest->note ? ' (' . $fundRequest->note . ')' : ''),
                        'status'          => 'delivered',
                    ]);

                    $stock = CurrentFund::where('user_id', $fundRequest->user_id)->lockForUpdate()->first();
                    if ($stock) {
                        $stock->increment('balance', $requestedAmount);
                    } else {
                        CurrentFund::create([
                            'user_id' => $fundRequest->user_id,
                            'balance' => $requestedAmount,
                        ]);
                    }

                    FundTransferLedger::create([
                        'ref_type'  => 'Distribution',
                        'ref_id'    => $dist->id,
                        'amount'    => $requestedAmount,
                        'direction' => 'IN',
                        'note'      => 'Requisition #' . $fundRequest->id . ($fundRequest->note ? ': ' . $fundRequest->note : ''),
                    ]);
                }
            });

            if ($fundRequest->user_id) {
                \App\Services\NotificationService::notifyMr(
                    (int) $fundRequest->user_id,
                    'Fund Request Approved',
                    'Your fund request #' . $fundRequest->id . ' (' . number_format((float) $fundRequest->amount, 2) . ' BDT) has been approved and delivered.',
                    'fund_request',
                    (int) $fundRequest->id
                );
            }

            return response()->json([
                'success' => true,
                'ok'      => true,
                'msg'     => 'Fund request approved & delivered to MR balance.',
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'msg' => 'Something went wrong: ' . $e->getMessage()], 500);
        }
    }
}
