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
                    <input type="number" step="0.01" min="0.01" name="received_amount" id="fd_received_amount"
                           class="form-control radius-8" value="{{ $prefillAmt }}">
                    <small class="text-muted">Verify and enter the exact amount to credit to MR's Current Fund.</small>
                    <div class="invalid-feedback d-block received_amount-error" style="display:none"></div>
                </div>

                <div id="fdShortfallAlert" class="alert alert-warning py-2 px-3 mb-3 text-xs" style="display:none;"></div>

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
        const targetAmt = {{ json_encode($targetAmt) }};
        const $status = document.getElementById('fd_status_select');
        const $deliveryFields = document.getElementById('fdDeliveryFields');
        const $receivedInput = document.getElementById('fd_received_amount');
        const $shortAlert = document.getElementById('fdShortfallAlert');

        function syncDeliveryFields() {
            if (!$status || !$deliveryFields) return;
            const isDelivered = $status.value === 'delivered';
            $deliveryFields.style.display = isDelivered ? 'block' : 'none';
            if ($receivedInput) {
                $receivedInput.disabled = !isDelivered;
            }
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
        if ($receivedInput) $receivedInput.addEventListener('input', syncShortfall);
        syncDeliveryFields();
    })();
</script>
@endif
