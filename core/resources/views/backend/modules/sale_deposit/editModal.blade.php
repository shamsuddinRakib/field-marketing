<div class="modal-header py-16 px-24 border-0">
    <h5 class="modal-title fw-bold">Edit Pending Deposit</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<div class="modal-body p-24">
    <form id="saleDepositEditForm" action="{{ route('sale-deposits.update', $saleDeposit->id) }}" method="post" data-ajax="true" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="row g-3">
            {{-- Marketing Representative --}}
            <div class="col-md-12">
                <label class="form-label text-sm fw-medium mb-1">Marketing Representative <span class="text-danger">*</span></label>
                <input type="text" class="form-control" value="{{ $saleDeposit->user?->name ?? ('User #' . $saleDeposit->user_id) }}" readonly>
                <input type="hidden" name="user_id" value="{{ $saleDeposit->user_id }}">
            </div>

            {{-- Deposit Amount --}}
            <div class="col-md-6">
                <label class="form-label text-sm fw-medium mb-1">Deposit Amount (৳) <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text bg-light">৳</span>
                    <input type="number" name="amount" min="1" step="0.01" value="{{ $saleDeposit->amount }}"
                        class="form-control radius-8" required>
                </div>
                <div class="invalid-feedback d-block amount-error" style="display:none"></div>
            </div>

            {{-- Payment Method --}}
            <div class="col-md-6">
                <label class="form-label text-sm fw-medium mb-1">Payment Method <span class="text-danger">*</span></label>
                <select name="payment_method" class="form-select" required>
                    <option value="cash" @selected($saleDeposit->payment_method === 'cash')>Cash in Hand</option>
                    <option value="bank" @selected($saleDeposit->payment_method === 'bank')>Bank Transfer / Deposit</option>
                    <option value="bkash" @selected($saleDeposit->payment_method === 'bkash')>bKash</option>
                    <option value="nagad" @selected($saleDeposit->payment_method === 'nagad')>Nagad</option>
                    <option value="rocket" @selected($saleDeposit->payment_method === 'rocket')>Rocket</option>
                </select>
                <div class="invalid-feedback d-block payment_method-error" style="display:none"></div>
            </div>

            {{-- Deposit Date --}}
            <div class="col-md-6">
                <label class="form-label text-sm fw-medium mb-1">Deposit Date</label>
                <input type="date" name="deposit_date" value="{{ $saleDeposit->deposit_date?->toDateString() }}" class="form-control radius-8">
                <div class="invalid-feedback d-block deposit_date-error" style="display:none"></div>
            </div>

            {{-- Trx ID / Receipt No --}}
            <div class="col-md-6">
                <label class="form-label text-sm fw-medium mb-1">Trx ID / Slip / Voucher No</label>
                <input type="text" name="txn_id" value="{{ $saleDeposit->txn_id }}" class="form-control radius-8">
                <div class="invalid-feedback d-block txn_id-error" style="display:none"></div>
            </div>

            {{-- Attachment --}}
            <div class="col-md-6">
                <label class="form-label text-sm fw-medium mb-1">Attachment <span class="text-danger">*</span></label>
                <input type="file" name="attachment" class="form-control form-control-sm radius-8 p-1"
                    accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt"
                    {{ empty($saleDeposit->attachment) ? 'required' : '' }}>
                <div class="invalid-feedback d-block attachment-error" style="display:none"></div>
                @if (!empty($saleDeposit->attachment))
                    <small class="d-block mt-1 text-muted">
                        Current file: <a href="{{ asset($saleDeposit->attachment) }}" target="_blank" class="text-primary">Open</a>
                    </small>
                @endif
            </div>

            {{-- Note / Description --}}
            <div class="col-md-6">
                <label class="form-label text-sm fw-medium mb-1">Note / Description</label>
                <input type="text" name="note" value="{{ $saleDeposit->note }}" class="form-control radius-8">
                <div class="invalid-feedback d-block note-error" style="display:none"></div>
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-end gap-3 mt-24 pt-16 border-top">
            <button type="button" class="btn border border-secondary text-secondary px-24 py-9 radius-8"
                data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary px-32 py-10 radius-8">
                Update Deposit
            </button>
        </div>
    </form>
</div>
