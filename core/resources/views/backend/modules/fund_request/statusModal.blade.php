<div class="modal-header">
    <p class="modal-title fw-bold text-xl">Change Fund Request Status</p>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form action="{{ route('fund-request.updateStatus', $fundRequest->id) }}" method="POST" data-ajax="true">
    @csrf
    @php
        $reqStatus = $fundRequest->status ?: 'pending';
        $isLocked = in_array($reqStatus, ['approved', 'received'], true);
        $isReported = $fundRequest->isReportedByMr();
        $currentCollectionType = $fundRequest->collection_type ?: 'office';
        $collectionTypes = \App\Models\backend\FundRequest::COLLECTION_TYPES;
        $requestedAmt = (float) $fundRequest->amount;
        $receivedAmt = ($reqStatus === 'received' || $isReported)
            ? (float) ($fundRequest->received_amount ?? $fundRequest->fundDistribution?->received_amount ?? $fundRequest->effectiveReceivedAmount())
            : null;
        $shortAmt = ($receivedAmt !== null) ? max(0.0, round($requestedAmt - $receivedAmt, 2)) : 0.0;
        $extraAmt = ($receivedAmt !== null) ? max(0.0, round($receivedAmt - $requestedAmt, 2)) : 0.0;
    @endphp
    <div class="modal-body">
        <div class="p-3 mb-3 rounded bg-light border text-sm">
            <div class="d-flex justify-content-between flex-wrap gap-2">
                <div><strong>MR:</strong> {{ optional($fundRequest->user)->name ?? '—' }}</div>
                <div><strong>Requested Amount:</strong> ৳{{ number_format($requestedAmt, 2) }}</div>
            </div>
            @if (!empty($fundRequest->note))
                <div class="mt-1 text-muted"><small><strong>MR Note:</strong> {{ $fundRequest->note }}</small></div>
            @endif
            @if ($fundRequest->resolvedSourceDisplay())
                <div class="mt-1"><small><strong>Assigned Source:</strong> {{ $fundRequest->resolvedSourceDisplay() }}</small></div>
            @endif
        </div>

        <div class="mb-3">
            <label for="fr_status_select" class="form-label fw-semibold">Select Status</label>
            <select name="status" id="fr_status_select" class="form-select" {{ $isLocked ? 'disabled' : '' }}>
                <option value="pending" {{ $reqStatus == 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="approved" {{ $reqStatus == 'approved' ? 'selected' : '' }}>Approved / Queue for Disbursement</option>
                <option value="rejected" {{ $reqStatus == 'rejected' ? 'selected' : '' }}>Rejected</option>
                @if ($reqStatus === 'received')
                    <option value="received" selected>Received</option>
                @endif
            </select>
        </div>

        @if (!$isLocked)
            <div id="frCollectionSourceWrap" class="border rounded p-3 mb-3 bg-neutral-50" style="display: {{ $reqStatus === 'approved' ? 'block' : 'none' }};">
                <p class="fw-semibold text-sm mb-2">Collection Source Instructions (Where MR will collect the fund)</p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="fr_collection_type" class="form-label text-sm mb-1">Source Type</label>
                        <select name="collection_type" id="fr_collection_type" class="form-select">
                            @foreach ($collectionTypes as $key => $label)
                                <option value="{{ $key }}" {{ $currentCollectionType === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6" id="frLibraryWrap" style="display: {{ $currentCollectionType === 'library' ? 'block' : 'none' }};">
                        <label for="fr_library_id" class="form-label text-sm mb-1">Select Library <span class="text-danger">*</span></label>
                        <select class="form-control form-control-sm js-s2-ajax" name="library_id" id="fr_library_id"
                                data-url="{{ route('library.libraries.select2') }}" data-placeholder="Select Library">
                            @if ($fundRequest->library_id && $fundRequest->library)
                                <option value="{{ $fundRequest->library_id }}" selected>{{ $fundRequest->library->library_name }}</option>
                            @endif
                        </select>
                        <div class="invalid-feedback d-block library_id-error" style="display:none"></div>
                    </div>

                    <div class="col-12">
                        <label for="fr_collection_source" class="form-label text-sm mb-1">Source Details / Instruction (Optional)</label>
                        <input type="text" name="collection_source" id="fr_collection_source" class="form-control radius-8"
                               value="{{ $fundRequest->collection_source }}"
                               placeholder="e.g., Head Office cash / bKash 017XXXXXXXX / Person name">
                        <div class="invalid-feedback d-block collection_source-error" style="display:none"></div>
                    </div>
                </div>
            </div>
        @endif

        <div class="alert alert-info py-2 px-3 mt-2 mb-0 text-xs">
            <i class="ri-information-line me-1"></i>
            <strong>Note:</strong> Approving this requisition queues it into <strong>Fund Distribution</strong> with the selected source. Funds are credited to MR's Current Fund only after MR submits the received amount and Admin confirms it as <strong>Delivered</strong> in Fund Distribution.
        </div>

        @if ($isReported)
            <div class="alert alert-warning py-2 px-3 mt-2 mb-0 text-xs">
                <i class="ri-time-line me-1"></i>
                <strong>MR Reported (Pending Admin Confirmation):</strong> ৳{{ number_format((float) ($receivedAmt ?? $requestedAmt), 2) }}
                @if ($shortAmt > 0)
                    <span class="text-danger fw-semibold ms-1">(Shortfall: ৳{{ number_format($shortAmt, 2) }})</span>
                @elseif ($extraAmt > 0)
                    <span class="text-primary fw-semibold ms-1">(Extra: +৳{{ number_format($extraAmt, 2) }})</span>
                @endif
                @if ($fundRequest->received_at)
                    <div><small>Reported At: {{ $fundRequest->received_at->format('d M Y, h:i A') }}</small></div>
                @endif
                @if ($fundRequest->received_note)
                    <div><small>MR Note: {{ $fundRequest->received_note }}</small></div>
                @endif
                <div class="mt-2">
                    <a href="{{ route('fund-distribution.index') }}" class="btn btn-sm btn-warning">Go to Fund Distribution to Confirm</a>
                </div>
            </div>
        @elseif ($reqStatus === 'received')
            <div class="alert alert-success py-2 px-3 mt-2 mb-0 text-xs">
                <i class="ri-checkbox-circle-line me-1"></i>
                <strong>Confirmed Received:</strong> ৳{{ number_format((float) ($receivedAmt ?? $requestedAmt), 2) }}
                @if ($shortAmt > 0)
                    <span class="text-danger fw-semibold ms-2">(Shortfall: ৳{{ number_format($shortAmt, 2) }})</span>
                @elseif ($extraAmt > 0)
                    <span class="text-primary fw-semibold ms-2">(Extra: +৳{{ number_format($extraAmt, 2) }})</span>
                @endif
                @if ($fundRequest->received_at)
                    <div><small>Confirmed At: {{ $fundRequest->received_at->format('d M Y, h:i A') }}</small></div>
                @endif
                @if ($fundRequest->received_note)
                    <div><small>Note: {{ $fundRequest->received_note }}</small></div>
                @endif
            </div>
        @endif
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-dark" data-bs-dismiss="modal">Close</button>
        @if (!$isLocked)
            <button type="submit" class="btn btn-info">Update Status</button>
        @endif
    </div>
</form>

<script>
    (function () {
        if (window.S2 && window.S2.auto) {
            window.S2.auto();
        }

        const $status = document.getElementById('fr_status_select');
        const $sourceWrap = document.getElementById('frCollectionSourceWrap');
        const $typeSelect = document.getElementById('fr_collection_type');
        const $libWrap = document.getElementById('frLibraryWrap');
        const $libSelect = document.getElementById('fr_library_id');
        const $sourceInput = document.getElementById('fr_collection_source');

        const placeholders = {
            office: 'e.g., Head Office cash desk / Accountant name',
            library: 'e.g., Ask Manager / Invoice ref (optional)',
            bank_mfs: 'e.g., bKash 017XXXXXXXX / Bank A/C & Txn note',
            other: 'e.g., Courier / Person name & contact'
        };

        function syncVisibility() {
            if (!$status || !$sourceWrap) return;
            const isApproved = $status.value === 'approved';
            $sourceWrap.style.display = isApproved ? 'block' : 'none';

            if ($typeSelect && $libWrap) {
                const isLibrary = $typeSelect.value === 'library';
                $libWrap.style.display = isLibrary ? 'block' : 'none';
                if (!isLibrary && $libSelect) {
                    if (window.jQuery && window.jQuery($libSelect).hasClass('select2-hidden-accessible')) {
                        window.jQuery($libSelect).val(null).trigger('change');
                    } else {
                        $libSelect.value = '';
                    }
                } else if (isApproved && isLibrary && window.S2 && window.S2.auto) {
                    window.S2.auto();
                }
                if ($sourceInput && placeholders[$typeSelect.value]) {
                    $sourceInput.placeholder = placeholders[$typeSelect.value];
                }
            }
        }

        if ($status) $status.addEventListener('change', syncVisibility);
        if ($typeSelect) $typeSelect.addEventListener('change', syncVisibility);
        syncVisibility();
    })();
</script>
