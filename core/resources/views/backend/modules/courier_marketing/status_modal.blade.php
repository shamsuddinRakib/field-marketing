@php
    $status = $courierMarketing->status;
    $repUser = $courierMarketing->representative?->user;
    $repEmpId = $courierMarketing->representative?->employee_id;
    $instName = $courierMarketing->institution?->institution_name
        ?? ($courierMarketing->teacher?->institution?->institution_name ?? '-');
    $totalQty = (int) $courierMarketing->items->sum('quantity');

    $isRejectedOrReturned = in_array($status, ['rejected', 'returned'], true);
    $stepRank = match ($status) {
        'pending' => 1,
        'packaging' => 2,
        'dispatched', 'in_transit', 'partially_received', 'failed', 'delivered' => 3,
        'received', 'returned', 'rejected' => 4,
        default => 1,
    };

    $statusBadgeClass = match ($status) {
        'received', 'delivered' => 'bg-success-focus text-success-600 border border-success-main',
        'packaging', 'partially_received' => 'bg-info-focus text-info-600 border border-info-main',
        'dispatched', 'in_transit' => 'bg-primary-50 text-primary-600 border border-primary-200',
        'failed', 'returned', 'rejected' => 'bg-danger-focus text-danger-600 border border-danger-main',
        default => 'bg-warning-focus text-warning-600 border border-warning-main',
    };

    $modalTitle = match ($currentStage) {
        'approval'    => 'Admin Approval & Packaging Dispatch',
        'packaging'   => 'Packaging Verification & Dispatch',
        'call_center' => 'Call Center & Delivery Verification',
        default       => 'Courier Workflow Summary',
    };
@endphp

<style>
    .cm-stepper {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 8px;
    }
    .cm-step {
        padding: 8px 10px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        text-align: center;
        font-size: 11px;
        line-height: 1.3;
    }
    .cm-step.is-done {
        background: #ecfdf5;
        border-color: #86efac;
        color: #166534;
    }
    .cm-step.is-active {
        background: #eff6ff;
        border-color: #60a5fa;
        color: #1d4ed8;
        font-weight: 600;
    }
    .cm-step.is-danger {
        background: #fef2f2;
        border-color: #fca5a5;
        color: #b91c1c;
        font-weight: 600;
    }
    .cm-products-scroll {
        max-height: 155px;
        overflow-y: auto;
        overscroll-behavior: contain;
    }
    @media (max-width: 575.98px) {
        .cm-stepper {
            grid-template-columns: repeat(2, 1fr);
        }
    }
</style>

<div class="modal-header py-16 px-24 border-bottom" data-modal-key="courier-marketing-status">
    <div class="d-flex align-items-center justify-content-between gap-2 w-100 pe-2 flex-wrap">
        <h5 class="modal-title d-flex align-items-center gap-2 mb-0 fs-6 fw-semibold">
            <iconify-icon icon="{{ $currentStage === 'packaging' ? 'lucide:package-check' : ($currentStage === 'approval' ? 'lucide:check-circle' : 'lucide:phone-call') }}"
                class="text-warning text-xl flex-shrink-0"></iconify-icon>
            <span>{{ $modalTitle }} #CM-{{ $courierMarketing->id }}</span>
        </h5>
        <span class="badge {{ $statusBadgeClass }} px-10 py-4 radius-4 text-xs fw-semibold">
            {{ $courierMarketing->statusLabel() }}
        </span>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<div class="modal-body p-24">
    {{-- Sequential Progress Stepper --}}
    <div class="cm-stepper mb-16">
        <div class="cm-step {{ $stepRank > 1 ? 'is-done' : 'is-active' }}">
            <div class="fw-semibold">1. Pending</div>
            <div class="text-muted">MR Request</div>
        </div>
        <div class="cm-step {{ $stepRank > 2 ? 'is-done' : ($stepRank === 2 ? 'is-active' : '') }}">
            <div class="fw-semibold">2. Packaging</div>
            <div class="text-muted">Admin Approved</div>
        </div>
        <div class="cm-step {{ $stepRank > 3 ? 'is-done' : ($stepRank === 3 ? 'is-active' : '') }}">
            <div class="fw-semibold">3. Dispatched</div>
            <div class="text-muted">Call Center</div>
        </div>
        <div class="cm-step {{ $stepRank === 4 ? ($isRejectedOrReturned ? 'is-danger' : 'is-done') : '' }}">
            <div class="fw-semibold">4. {{ $isRejectedOrReturned ? $courierMarketing->statusLabel() : 'Verified' }}</div>
            <div class="text-muted">{{ $isRejectedOrReturned ? 'Closed' : 'Completed' }}</div>
        </div>
    </div>

    {{-- Quick Info Card --}}
    <div class="p-16 bg-neutral-50 radius-8 border border-neutral-200 mb-20">
        <div class="row g-3">
            <div class="col-md-6">
                <span class="text-xs text-secondary d-block">Marketing Representative (MR)</span>
                <span class="fw-semibold text-dark">{{ $repUser?->name ?? '-' }}</span>
                @if ($repEmpId)
                    <span class="badge bg-light text-dark border ms-1">{{ $repEmpId }}</span>
                @endif
            </div>
            <div class="col-md-6">
                <span class="text-xs text-secondary d-block">Teacher</span>
                <span class="fw-semibold text-dark">{{ $courierMarketing->teacher?->teacher_name ?? '-' }}</span>
                @if ($courierMarketing->teacher?->phone)
                    <span class="badge bg-light text-primary border ms-1">{{ $courierMarketing->teacher->phone }}</span>
                @endif
            </div>
            <div class="col-md-6">
                <span class="text-xs text-secondary d-block">Institution</span>
                <span class="text-dark">{{ $instName }}</span>
            </div>
            <div class="col-md-3 col-6">
                <span class="text-xs text-secondary d-block">Courier Company</span>
                <span class="text-dark">{{ $courierMarketing->courier_company ?: '-' }}</span>
            </div>
            <div class="col-md-3 col-6">
                <span class="text-xs text-secondary d-block">Dispatch Date</span>
                <span class="text-dark">{{ $courierMarketing->dispatch_date?->format('d M, Y') ?? '-' }}</span>
            </div>

            <div class="col-12 mt-2 pt-2 border-top">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-xs text-secondary fw-semibold">Products Requested ({{ $courierMarketing->items->count() }})</span>
                    <span class="badge bg-primary-50 text-primary-600 border border-primary-200 px-8 py-2 text-xs fw-semibold">
                        Total Qty: {{ number_format($totalQty) }}
                    </span>
                </div>
                <div class="border rounded bg-white cm-products-scroll">
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                            @foreach ($courierMarketing->items as $idx => $item)
                                <tr>
                                    <td class="ps-12 text-xs text-muted" style="width: 34px;">{{ $idx + 1 }}</td>
                                    <td class="text-xs text-dark">{{ $item->product?->name ?? 'Book' }}</td>
                                    <td class="pe-12 text-end" style="width: 70px;">
                                        <span class="badge bg-light text-primary border">x {{ (int) $item->quantity }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Stage Action Form / Read-Only State --}}
    @if (empty($allowedStatuses))
        <div class="alert {{ $isRejectedOrReturned ? 'alert-danger' : 'alert-success' }} text-sm radius-8 mb-16">
            This courier entry is finalized as <strong>{{ $courierMarketing->statusLabel() }}</strong>. No further stage changes are pending.
        </div>
    @elseif (!$canAct)
        <div class="alert alert-info text-sm radius-8 mb-16">
            @if ($currentStage === 'approval')
                This request is currently <strong>Pending</strong> and waiting for <strong>Admin Approval</strong> before moving to Packaging.
            @elseif ($currentStage === 'packaging')
                This request is currently in the <strong>Packaging</strong> stage. It will become available to the Call Center once packaging is completed and dispatched.
            @else
                This parcel has been dispatched and is currently handled by the <strong>Call Center</strong> team.
            @endif
        </div>
    @else
        <form action="{{ route('courier-marketings.updateStatus', $courierMarketing->id) }}" method="post" data-ajax="true">
            @csrf
            <div class="row">
                @if ($currentStage === 'approval')
                    <div class="col-12 mb-16">
                        <label class="form-label text-sm fw-semibold mb-6">Admin Decision <span class="text-danger">*</span></label>
                        <select name="status" class="form-select radius-8" required>
                            @foreach ($allowedStatuses as $val => $label)
                                <option value="{{ $val }}" {{ $val === 'packaging' ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block status-error" style="display:none"></div>
                    </div>

                    <div class="col-12 mb-16">
                        <label class="form-label text-sm fw-semibold mb-6">Admin Approval Note (Optional)</label>
                        <textarea name="note" class="form-control radius-8" rows="2"
                            placeholder="e.g. Approved, please pack and dispatch via Sundarban Courier."></textarea>
                        <div class="invalid-feedback d-block note-error" style="display:none"></div>
                    </div>
                @elseif ($currentStage === 'packaging')
                    <div class="col-12 mb-16">
                        <label class="form-label text-sm fw-semibold mb-6">Packaging Action <span class="text-danger">*</span></label>
                        <select name="status" class="form-select radius-8" required>
                            @foreach ($allowedStatuses as $val => $label)
                                <option value="{{ $val }}" {{ $val === 'dispatched' ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block status-error" style="display:none"></div>
                    </div>

                    <div class="col-md-6 mb-16">
                        <label class="form-label text-sm fw-semibold mb-6">Courier Company</label>
                        <input type="text" name="courier_company" class="form-control radius-8" list="cmStatusCourierList"
                            value="{{ $courierMarketing->courier_company }}" placeholder="e.g. Sundarban, Steadfast">
                        <datalist id="cmStatusCourierList">
                            <option value="Sundarban Courier Service">
                            <option value="Steadfast Courier">
                            <option value="SA Paribahan">
                            <option value="Pathao Courier">
                            <option value="RedX Logistics">
                            <option value="Karatoa Courier">
                            <option value="eCourier">
                        </datalist>
                        <div class="invalid-feedback d-block courier_company-error" style="display:none"></div>
                    </div>

                    <div class="col-md-6 mb-16">
                        <label class="form-label text-sm fw-semibold mb-6">Actual Dispatch Date</label>
                        <input type="date" name="dispatch_date" class="form-control radius-8"
                            value="{{ $courierMarketing->dispatch_date?->format('Y-m-d') ?? date('Y-m-d') }}">
                        <div class="invalid-feedback d-block dispatch_date-error" style="display:none"></div>
                    </div>

                    <div class="col-12 mb-16">
                        <label class="form-label text-sm fw-semibold mb-6">Packaging Note (Optional)</label>
                        <textarea name="note" class="form-control radius-8" rows="2"
                            placeholder="e.g. Packed 5 books safely and handed over to courier."></textarea>
                        <div class="invalid-feedback d-block note-error" style="display:none"></div>
                    </div>
                @else
                    <div class="col-md-6 mb-16">
                        <label class="form-label text-sm fw-semibold mb-6">Call / Delivery Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select radius-8" required>
                            @foreach ($allowedStatuses as $val => $label)
                                <option value="{{ $val }}" {{ $courierMarketing->status === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block status-error" style="display:none"></div>
                    </div>

                    <div class="col-md-6 mb-16">
                        <label class="form-label text-sm fw-semibold mb-6">Delivery / Confirmation Date</label>
                        <input type="date" name="delivery_date" class="form-control radius-8"
                            value="{{ old('delivery_date', $courierMarketing->delivery_date?->format('Y-m-d') ?? date('Y-m-d')) }}">
                        <div class="invalid-feedback d-block delivery_date-error" style="display:none"></div>
                    </div>

                    <div class="col-12 mb-16">
                        <label class="form-label text-sm fw-semibold mb-6">Teacher Feedback / Call Center Note</label>
                        <textarea name="note" class="form-control radius-8" rows="3"
                            placeholder="e.g. টিচারের সাথে কথা হয়েছে, তিনি বইগুলো পেয়েছেন এবং ধন্যবাদ জানিয়েছেন।"></textarea>
                        <div class="invalid-feedback d-block note-error" style="display:none"></div>
                    </div>
                @endif
            </div>

            <div class="d-flex align-items-center justify-content-end gap-2 mt-8">
                <button type="button" class="btn border border-secondary-400 text-secondary-600 px-24 py-8 radius-8" data-bs-dismiss="modal">
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary px-28 py-8 radius-8">
                    @if ($currentStage === 'approval')
                        Confirm Approval
                    @elseif ($currentStage === 'packaging')
                        Complete Packaging
                    @else
                        Update Status
                    @endif
                </button>
            </div>
        </form>
    @endif

    @if (trim((string) $courierMarketing->note) !== '')
        <div class="mt-16 pt-12 border-top">
            <label class="form-label text-xs text-muted mb-4">Activity & Call History Notes:</label>
            <div class="p-10 bg-light rounded text-xs text-secondary" style="white-space: pre-line; max-height: 130px; overflow-y: auto;">{{ trim((string) $courierMarketing->note) }}</div>
        </div>
    @endif

    @if (empty($allowedStatuses) || !$canAct)
        <div class="d-flex justify-content-end mt-12">
            <button type="button" class="btn btn-outline-secondary px-24 py-8 radius-8" data-bs-dismiss="modal">Close</button>
        </div>
    @endif
</div>
