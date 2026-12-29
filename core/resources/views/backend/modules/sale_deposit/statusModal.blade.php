<style>
    @media (min-width: 576px) {
        #AjaxModal .modal-dialog {
            max-width: 480px !important;
        }
    }
</style>

<div class="modal-header py-16 px-24 border-bottom d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center gap-2">
        <div class="w-36-px h-36-px bg-primary-50 text-primary-600 rounded-circle d-flex align-items-center justify-content-center flex-shrink-0">
            <iconify-icon icon="solar:wallet-money-bold" class="text-xl"></iconify-icon>
        </div>
        <div>
            <h6 class="modal-title fw-bold mb-0 text-dark">Update Deposit Status</h6>
            <span class="text-xs text-secondary-light">
                Deposit #{{ $saleDeposit->id }} &bull; {{ $saleDeposit->deposit_date ? \Carbon\Carbon::parse($saleDeposit->deposit_date)->format('d M, Y') : 'Today' }}
            </span>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<form action="{{ route('sale-deposits.updateStatus', $saleDeposit->id) }}" method="POST" data-ajax="true">
    @csrf
    <div class="modal-body p-24">
        {{-- Deposit Summary Card --}}
        <div class="card border radius-12 bg-light p-16 mb-20 shadow-none">
            <div class="row g-2">
                <div class="col-7">
                    <span class="text-xs text-secondary d-block">Marketing Representative</span>
                    <strong class="text-dark text-sm fw-semibold d-block">
                        {{ $saleDeposit->user?->name ?? ('User #' . $saleDeposit->user_id) }}
                    </strong>
                    <div class="d-flex align-items-center gap-2 mt-1">
                        @if ($saleDeposit->user?->phone)
                            <span class="text-xs text-muted d-inline-flex align-items-center gap-1">
                                <iconify-icon icon="solar:phone-outline"></iconify-icon>
                                {{ $saleDeposit->user->phone }}
                            </span>
                        @endif
                        @if ($saleDeposit->representative?->employee_id)
                            <span class="badge bg-primary-50 text-primary-600 text-xs px-6 py-2 radius-4">
                                {{ $saleDeposit->representative->employee_id }}
                            </span>
                        @endif
                    </div>
                </div>
                <div class="col-5 text-end">
                    <span class="text-xs text-secondary d-block">Deposit Amount</span>
                    <span class="fs-5 fw-bold text-success-main">৳ {{ number_format($saleDeposit->amount, 2) }}</span>
                </div>

                <div class="col-12"><hr class="my-1 border-dashed"></div>

                <div class="col-6">
                    <span class="text-xs text-secondary d-block">Payment Method</span>
                    <span class="badge bg-primary-50 text-primary-600 text-xs px-8 py-3 radius-4 fw-medium mt-1">
                        {{ ucfirst($saleDeposit->payment_method) }}
                    </span>
                </div>
                <div class="col-6 text-end">
                    <span class="text-xs text-secondary d-block">Trx / Ref ID</span>
                    <span class="text-dark font-monospace text-xs fw-semibold mt-1 d-block">
                        {{ $saleDeposit->txn_id ?: '—' }}
                    </span>
                </div>

                @if ($saleDeposit->note)
                    <div class="col-12 mt-1">
                        <span class="text-xs text-secondary d-block">Note / Remark</span>
                        <span class="text-xs text-dark">{{ $saleDeposit->note }}</span>
                    </div>
                @endif

                @if (!empty($saleDeposit->attachment))
                    <div class="col-12 mt-1">
                        <span class="text-xs text-secondary d-block">Attachment</span>
                        <a href="{{ asset($saleDeposit->attachment) }}" target="_blank"
                            class="btn btn-sm btn-outline-primary px-10 py-4 radius-4 d-inline-flex align-items-center gap-1 mt-1">
                            <iconify-icon icon="mdi:paperclip"></iconify-icon> View Attachment
                        </a>
                    </div>
                @endif
            </div>
        </div>

        {{-- Status Selector --}}
        <div>
            <label for="depositStatusSelect" class="form-label fw-semibold text-sm mb-8">Select New Status <span class="text-danger">*</span></label>
            <select name="status" id="depositStatusSelect" class="form-select form-select-sm radius-8" required>
                <option value="pending" @selected($saleDeposit->status === 'pending')>Pending (Review)</option>
                <option value="approved" @selected($saleDeposit->status === 'approved')>Approved (Confirm Cash Received)</option>
                <option value="rejected" @selected($saleDeposit->status === 'rejected')>Rejected (Cancel Deposit)</option>
            </select>

            <div id="depositAlertApproved" class="alert alert-success py-2 px-3 radius-8 text-xs mt-12 mb-0 d-flex align-items-center gap-2 {{ $saleDeposit->status === 'approved' ? '' : 'd-none' }}">
                <iconify-icon icon="solar:check-circle-outline" class="text-lg flex-shrink-0"></iconify-icon>
                <span>Approving will confirm receipt of <strong>৳ {{ number_format($saleDeposit->amount, 2) }}</strong> and deduct it from the representative's live cash balance in hand.</span>
            </div>

            <div id="depositAlertPending" class="alert alert-warning py-2 px-3 radius-8 text-xs mt-12 mb-0 d-flex align-items-center gap-2 {{ $saleDeposit->status === 'pending' ? '' : 'd-none' }}">
                <iconify-icon icon="solar:clock-circle-outline" class="text-lg flex-shrink-0"></iconify-icon>
                <span>This deposit is pending review. Live cash balance in hand remains unchanged.</span>
            </div>

            <div id="depositAlertRejected" class="alert alert-danger py-2 px-3 radius-8 text-xs mt-12 mb-0 d-flex align-items-center gap-2 {{ $saleDeposit->status === 'rejected' ? '' : 'd-none' }}">
                <iconify-icon icon="solar:danger-circle-outline" class="text-lg flex-shrink-0"></iconify-icon>
                <span>Rejecting will cancel this deposit. The representative's balance will not be deducted.</span>
            </div>
        </div>
    </div>

    <div class="modal-footer py-14 px-24 border-top bg-light-50 d-flex align-items-center justify-content-end gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm px-20 py-8 radius-8" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary btn-sm px-24 py-8 radius-8 d-inline-flex align-items-center gap-1">
            <iconify-icon icon="solar:check-circle-outline" class="text-lg"></iconify-icon>
            Update Status
        </button>
    </div>
</form>

<script>
    (function() {
        const select = document.getElementById('depositStatusSelect');
        const alertApproved = document.getElementById('depositAlertApproved');
        const alertPending = document.getElementById('depositAlertPending');
        const alertRejected = document.getElementById('depositAlertRejected');

        if (select) {
            select.addEventListener('change', function() {
                const val = this.value;
                if (alertApproved) alertApproved.classList.toggle('d-none', val !== 'approved');
                if (alertPending) alertPending.classList.toggle('d-none', val !== 'pending');
                if (alertRejected) alertRejected.classList.toggle('d-none', val !== 'rejected');
            });
        }
    })();
</script>
