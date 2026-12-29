<div class="modal-header py-16 px-24 border-0">
    <h5 class="modal-title fw-bold">Deposit Sale Amount to Admin</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<div class="modal-body p-24">
    <form id="saleDepositCreateForm" action="{{ route('sale-deposits.store') }}" method="post" data-ajax="true" enctype="multipart/form-data">
        @csrf
        <div class="row g-3">
            {{-- Marketing Representative --}}
            <div class="col-md-12">
                <label class="form-label text-sm fw-medium mb-1">Marketing Representative <span class="text-danger">*</span></label>
                <select class="form-control form-control-sm js-s2-ajax" name="user_id" id="deposit_user_id"
                    data-url="{{ route('marketing-representative.marketing-representatives.select2') }}"
                    data-placeholder="Select Marketing Representative" required>
                    <option value="">Select Representative</option>
                </select>
                <div class="invalid-feedback d-block user_id-error" style="display:none"></div>
            </div>

            {{-- Deposit Amount --}}
            <div class="col-md-6">
                <label class="form-label text-sm fw-medium mb-1">Deposit Amount (৳) <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text bg-light">৳</span>
                    <input type="number" name="amount" min="1" step="0.01" class="form-control radius-8"
                        placeholder="0.00" required>
                </div>
                <div class="invalid-feedback d-block amount-error" style="display:none"></div>
            </div>

            {{-- Payment Method --}}
            <div class="col-md-6">
                <label class="form-label text-sm fw-medium mb-1">Payment Method <span class="text-danger">*</span></label>
                <select name="payment_method" class="form-select" required>
                    <option value="cash" selected>Cash in Hand</option>
                    <option value="bank">Bank Transfer / Deposit</option>
                    <option value="bkash">bKash</option>
                    <option value="nagad">Nagad</option>
                    <option value="rocket">Rocket</option>
                </select>
                <div class="invalid-feedback d-block payment_method-error" style="display:none"></div>
            </div>

            {{-- Deposit Date --}}
            <div class="col-md-6">
                <label class="form-label text-sm fw-medium mb-1">Deposit Date</label>
                <input type="date" name="deposit_date" value="{{ $today }}" class="form-control radius-8">
                <div class="invalid-feedback d-block deposit_date-error" style="display:none"></div>
            </div>

            {{-- Trx ID / Receipt No --}}
            <div class="col-md-6">
                <label class="form-label text-sm fw-medium mb-1">Trx ID / Slip / Voucher No</label>
                <input type="text" name="txn_id" class="form-control radius-8" placeholder="e.g. TRX123456 or Slip #">
                <div class="invalid-feedback d-block txn_id-error" style="display:none"></div>
            </div>

            {{-- Attachment --}}
            <div class="col-md-6">
                <label class="form-label text-sm fw-medium mb-1">Attachment <span class="text-danger">*</span></label>
                <input type="file" name="attachment" class="form-control form-control-sm radius-8 p-1"
                    accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt" required>
                <div class="invalid-feedback d-block attachment-error" style="display:none"></div>
            </div>

            {{-- Note / Description --}}
            <div class="col-md-6">
                <label class="form-label text-sm fw-medium mb-1">Note / Description</label>
                <input type="text" name="note" class="form-control radius-8"
                    placeholder="e.g. Spot sale cash collection deposited to main office">
                <div class="invalid-feedback d-block note-error" style="display:none"></div>
            </div>

            {{-- Status Option --}}
            <div class="col-md-12">
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="status" id="statusApproved" value="approved" checked>
                    <label class="form-check-label fw-medium text-success" for="statusApproved">
                        Approved (Directly deducts cash from MR balance)
                    </label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="status" id="statusPending" value="pending">
                    <label class="form-check-label fw-medium text-warning" for="statusPending">
                        Pending (Requires admin confirmation later)
                    </label>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-end gap-3 mt-24 pt-16 border-top">
            <button type="button" class="btn border border-secondary text-secondary px-24 py-9 radius-8"
                data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary px-32 py-10 radius-8 d-inline-flex align-items-center gap-1">
                <iconify-icon icon="solar:check-circle-outline" class="text-lg"></iconify-icon>
                Save Deposit
            </button>
        </div>
    </form>
</div>

<script>
    if (window.S2 && typeof window.S2.auto === 'function') {
        window.S2.auto($('#saleDepositCreateForm'));
    } else if ($.fn.select2) {
        $('#deposit_user_id').select2({
            dropdownParent: $('#saleDepositCreateForm').closest('.modal'),
            ajax: {
                url: "{{ route('marketing-representative.marketing-representatives.select2') }}",
                dataType: 'json',
                delay: 250,
                data: function(params) {
                    return { q: params ? params.term : '' };
                },
                processResults: function(data) {
                    return Array.isArray(data?.results) ? { results: data.results } : { results: data };
                }
            },
            placeholder: 'Select Marketing Representative',
            allowClear: true,
            width: '100%'
        });
    }
</script>
