<div class="modal-header">
    <p class="modal-title fw-bold text-xl">Change Fund Distribution Status</p>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form action="{{ route('fund-distribution.updateStatus', $fundDistribution->id) }}" method="POST" data-ajax="true">
    @csrf
    @php
        $distStatus = $fundDistribution->status ?: 'pending';
        $isDelivered = $distStatus === 'delivered';
        $isReported = $fundDistribution->isReportedByMr();
        $targetAmt = (float) $fundDistribution->amount;
        $prefillAmt = $fundDistribution->received_amount !== null ? (float) $fundDistribution->received_amount : $targetAmt;
        $receivedAmt = $isDelivered ? $fundDistribution->effectiveReceivedAmount() : $prefillAmt;
        $shortAmt = max(0.0, round($targetAmt - $receivedAmt, 2));
        $extraAmt = max(0.0, round($receivedAmt - $targetAmt, 2));
        $selectedStatus = $isReported ? 'delivered' : $distStatus;
        $collectionTypes = \App\Models\backend\FundDistribution::COLLECTION_TYPES;
        $currentCollectionType = $fundDistribution->collection_type ?: ($fundDistribution->fundRequest?->collection_type ?: '');
        $currentLibraryId = $fundDistribution->library_id ?: $fundDistribution->fundRequest?->library_id;
        $currentLibrary = $fundDistribution->library ?: $fundDistribution->fundRequest?->library;
        $currentSourceDetail = $fundDistribution->collection_source ?: $fundDistribution->fundRequest?->collection_source;
    @endphp
    <div class="modal-body">
        <div class="p-3 mb-3 rounded bg-light border text-sm">
            <div class="d-flex justify-content-between flex-wrap gap-2">
                <div><strong>MR:</strong> {{ optional($fundDistribution->user)->name ?? '—' }}</div>
                <div><strong>Approved / Target Amount:</strong> ৳{{ number_format($targetAmt, 2) }}</div>
            </div>
            @if (!empty($fundDistribution->fund_request_id))
                <div class="mt-1"><small><strong>Requisition:</strong> #{{ $fundDistribution->fund_request_id }}</small></div>
            @endif
            @if ($fundDistribution->resolvedSourceDisplay())
                <div class="mt-1"><small><strong>Collection Source:</strong> {{ $fundDistribution->resolvedSourceDisplay() }}</small></div>
            @endif
        </div>

        @if ($isReported)
            <div class="alert alert-warning py-2 px-3 mb-3 text-xs">
                <i class="ri-user-received-2-line me-1"></i>
                <strong>MR Reported Received Amount:</strong> ৳{{ number_format($prefillAmt, 2) }}
                @if ($shortAmt > 0)
                    <span class="text-danger fw-semibold ms-1">(Short: ৳{{ number_format($shortAmt, 2) }})</span>
                @elseif ($extraAmt > 0)
                    <span class="text-primary fw-semibold ms-1">(Extra: +৳{{ number_format($extraAmt, 2) }})</span>
                @endif
                @if ($fundDistribution->resolvedSourceDisplay())
                    <div><small><strong>Reported Source:</strong> {{ $fundDistribution->resolvedSourceDisplay() }}</small></div>
                @endif
                @if ($fundDistribution->received_at)
                    <div><small>Reported At: {{ \Illuminate\Support\Carbon::parse($fundDistribution->received_at)->format('d M Y, h:i A') }}</small></div>
                @endif
                @if ($fundDistribution->fundRequest?->received_note)
                    <div><small>MR Note: {{ $fundDistribution->fundRequest->received_note }}</small></div>
                @endif
            </div>
        @endif

        <div class="mb-3">
            <label for="fd_status_select" class="form-label fw-semibold">Select Status</label>
            <select name="status" id="fd_status_select" class="form-select" {{ $isDelivered ? 'disabled' : '' }}>
                <option value="pending" {{ $selectedStatus == 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="delivered" {{ $selectedStatus == 'delivered' ? 'selected' : '' }}>Delivered (Confirm &amp; Add to Balance)</option>
            </select>
        </div>

        @if (!$isDelivered)
            <div id="fdDeliveryFields" class="border rounded p-3 mb-3 bg-neutral-50" style="display: {{ $selectedStatus === 'delivered' ? 'block' : 'none' }};">
                <div class="mb-3">
                    <label for="fd_received_amount" class="form-label text-sm fw-semibold">
                        Actual Confirmed Amount (৳) <span class="text-danger">*</span>
                    </label>
                    <input type="number" step="0.01" min="0.01" max="{{ $targetAmt }}" name="received_amount" id="fd_received_amount"
                           class="form-control radius-8" value="{{ $prefillAmt }}">
                    <small class="text-muted">Verify and enter the exact amount to credit to MR's Current Fund.</small>
                    <div class="invalid-feedback d-block received_amount-error" style="display:none"></div>
                </div>

                <div id="fdShortfallAlert" class="alert alert-warning py-2 px-3 mb-3 text-xs" style="display:none;"></div>

                <div class="border rounded p-3 mb-3 bg-white">
                    <p class="fw-semibold text-sm mb-2">Collection Source (Where MR collected / received the fund)</p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="fd_status_collection_type" class="form-label text-sm mb-1">Source Type</label>
                            <select name="collection_type" id="fd_status_collection_type" class="form-select">
                                <option value="">Select Source Type (Optional)</option>
                                @foreach ($collectionTypes as $key => $label)
                                    <option value="{{ $key }}" {{ $currentCollectionType === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6" id="fdStatusLibraryWrap" style="display: {{ $currentCollectionType === 'library' ? 'block' : 'none' }};">
                            <label for="fd_status_library_id" class="form-label text-sm mb-1">Select Library <span class="text-danger">*</span></label>
                            <select class="form-control form-control-sm js-s2-ajax" name="library_id" id="fd_status_library_id"
                                    data-url="{{ route('library.libraries.select2') }}" data-placeholder="Select Library">
                                @if ($currentLibraryId && $currentLibrary)
                                    <option value="{{ $currentLibraryId }}" selected>{{ $currentLibrary->library_name }}</option>
                                @endif
                            </select>
                            <div class="invalid-feedback d-block library_id-error" style="display:none"></div>
                        </div>

                        <div class="col-12">
                            <label for="fd_status_collection_source" class="form-label text-sm mb-1">Source Details (Optional)</label>
                            <input type="text" name="collection_source" id="fd_status_collection_source" class="form-control radius-8"
                                   value="{{ $currentSourceDetail }}"
                                   placeholder="e.g., Library note / bKash 017XXXXXXXX / Person name">
                            <div class="invalid-feedback d-block collection_source-error" style="display:none"></div>
                        </div>
                    </div>
                </div>

                <div>
                    <label for="fd_received_note" class="form-label text-sm fw-semibold">Admin Verification / Settlement Note (Optional)</label>
                    <input type="text" name="received_note" id="fd_received_note" class="form-control radius-8" maxlength="500"
                           placeholder="e.g., Verified with library manager — confirmed ৳{{ number_format($prefillAmt, 0) }}">
                    <div class="invalid-feedback d-block received_note-error" style="display:none"></div>
                </div>
            </div>

            <div class="alert alert-success py-2 px-3 mt-2 mb-0 text-xs">
                <i class="ri-check-double-line me-1"></i>
                <strong>Notice:</strong> Marking status as <strong>Delivered</strong> confirms this transaction and credits only the <strong>Actual Confirmed Amount</strong> to the representative's Current Fund.
            </div>
        @else
            <div class="alert alert-success py-2 px-3 mb-0 text-xs">
                <i class="ri-checkbox-circle-line me-1"></i>
                <strong>Delivered / Confirmed:</strong> ৳{{ number_format($receivedAmt, 2) }}
                @if ($shortAmt > 0)
                    <span class="text-danger fw-semibold ms-2">(Shortfall: ৳{{ number_format($shortAmt, 2) }})</span>
                @elseif ($extraAmt > 0)
                    <span class="text-primary fw-semibold ms-2">(Extra: +৳{{ number_format($extraAmt, 2) }})</span>
                @endif
                @if ($fundDistribution->resolvedSourceDisplay())
                    <div><small>Source: {{ $fundDistribution->resolvedSourceDisplay() }}</small></div>
                @endif
                @if ($fundDistribution->received_at)
                    <div><small>Settled At: {{ \Illuminate\Support\Carbon::parse($fundDistribution->received_at)->format('d M Y, h:i A') }}</small></div>
                @endif
                @if ($fundDistribution->fundRequest?->received_note)
                    <div><small>Note: {{ $fundDistribution->fundRequest->received_note }}</small></div>
                @endif
            </div>
        @endif
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-dark" data-bs-dismiss="modal">Close</button>
        @if (!$isDelivered)
            <button type="submit" class="btn btn-info">Update Status</button>
        @endif
    </div>
</form>

@if (!$isDelivered)
<script>
    (function () {
        if (window.S2 && window.S2.auto) {
            window.S2.auto();
        }

        const targetAmt = {{ json_encode($targetAmt) }};
        const $status = document.getElementById('fd_status_select');
        const $deliveryFields = document.getElementById('fdDeliveryFields');
        const $receivedInput = document.getElementById('fd_received_amount');
        const $shortAlert = document.getElementById('fdShortfallAlert');
        const $typeSelect = document.getElementById('fd_status_collection_type');
        const $libWrap = document.getElementById('fdStatusLibraryWrap');
        const $libSelect = document.getElementById('fd_status_library_id');
        const $sourceInput = document.getElementById('fd_status_collection_source');

        const placeholders = {
            library: 'e.g., Ask Manager / Invoice ref (optional)',
            bank_mfs: 'e.g., bKash 017XXXXXXXX / Bank A/C & Txn note',
            other: 'e.g., Courier / Person name & contact'
        };

        function syncSourceFields() {
            if (!$typeSelect || !$libWrap) return;
            const isLibrary = $typeSelect.value === 'library';
            $libWrap.style.display = isLibrary ? 'block' : 'none';
            if (!isLibrary && $libSelect) {
                if (window.jQuery && window.jQuery($libSelect).hasClass('select2-hidden-accessible')) {
                    window.jQuery($libSelect).val(null).trigger('change');
                } else {
                    $libSelect.value = '';
                }
            } else if (isLibrary && $status && $status.value === 'delivered' && window.S2 && window.S2.auto) {
                window.S2.auto();
            }
            if ($sourceInput) {
                $sourceInput.placeholder = placeholders[$typeSelect.value] || 'e.g., Library note / bKash 017XXXXXXXX / Person name';
            }
        }

        function syncDeliveryFields() {
            if (!$status || !$deliveryFields) return;
            const isDelivered = $status.value === 'delivered';
            $deliveryFields.style.display = isDelivered ? 'block' : 'none';
            if ($receivedInput) {
                $receivedInput.disabled = !isDelivered;
            }
            if ($typeSelect) $typeSelect.disabled = !isDelivered;
            if ($libSelect) $libSelect.disabled = !isDelivered;
            if ($sourceInput) $sourceInput.disabled = !isDelivered;
            syncSourceFields();
            syncShortfall();
        }

        function syncShortfall() {
            if (!$receivedInput || !$shortAlert || !$status || $status.value !== 'delivered') {
                if ($shortAlert) $shortAlert.style.display = 'none';
                return;
            }
            const actual = parseFloat($receivedInput.value);
            if (!isNaN(actual) && actual >= 0 && actual < targetAmt) {
                const shortAmt = (targetAmt - actual).toFixed(2);
                $shortAlert.textContent = 'Shortfall: ৳' + shortAmt + ' — Only ৳' + actual.toFixed(2) + ' will be added to MR Current Fund and the distribution will close as Delivered.';
                $shortAlert.style.display = 'block';
            } else if (!isNaN(actual) && actual > targetAmt) {
                const extraAmt = (actual - targetAmt).toFixed(2);
                $shortAlert.textContent = 'Extra: +৳' + extraAmt + ' above target — Total ৳' + actual.toFixed(2) + ' will be added to MR Current Fund.';
                $shortAlert.style.display = 'block';
            } else {
                $shortAlert.style.display = 'none';
            }
        }

        if ($status) $status.addEventListener('change', syncDeliveryFields);
        if ($typeSelect) $typeSelect.addEventListener('change', syncSourceFields);
        if ($receivedInput) $receivedInput.addEventListener('input', syncShortfall);
        syncDeliveryFields();
    })();
</script>
@endif
