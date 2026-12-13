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
        $requestedAmt = (float) $fundRequest->amount;
        $receivedAmt =
            $reqStatus === 'received' || $isReported
                ? (float) ($fundRequest->received_amount ??
                    ($fundRequest->fundDistribution?->received_amount ?? $fundRequest->effectiveReceivedAmount()))
                : null;
        $shortAmt = $receivedAmt !== null ? max(0.0, round($requestedAmt - $receivedAmt, 2)) : 0.0;
        $extraAmt = $receivedAmt !== null ? max(0.0, round($receivedAmt - $requestedAmt, 2)) : 0.0;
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
                <div class="mt-1"><small><strong>Collection Source:</strong>
                        {{ $fundRequest->resolvedSourceDisplay() }}</small></div>
            @endif
        </div>

        <div class="mb-3">
            <label for="fr_status_select" class="form-label fw-semibold">Select Status</label>
            <select name="status" id="fr_status_select" class="form-select" {{ $isLocked ? 'disabled' : '' }}>
                <option value="pending" {{ $reqStatus == 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="approved" {{ $reqStatus == 'approved' ? 'selected' : '' }}>Approved</option>
                <option value="rejected" {{ $reqStatus == 'rejected' ? 'selected' : '' }}>Rejected</option>
                @if ($reqStatus === 'received')
                    <option value="received" selected>Received</option>
                @endif
            </select>
        </div>

        <div class="alert alert-info py-2 px-3 mt-2 mb-0 text-xs">
            <i class="ri-information-line me-1"></i>
            <strong>Note:</strong> Approving this request immediately creates a <strong>Delivered</strong> Fund
            Distribution and credits the MR's Current Fund. MR will then confirm receipt (up to the requested amount)
            from the app.
        </div>

        @if ($isReported)
            <div class="alert alert-warning py-2 px-3 mt-2 mb-0 text-xs">
                <i class="ri-time-line me-1"></i>
                <strong>MR Reported (Pending Admin Confirmation):</strong>
                ৳{{ number_format((float) ($receivedAmt ?? $requestedAmt), 2) }}
                @if ($shortAmt > 0)
                    <span class="text-danger fw-semibold ms-1">(Shortfall: ৳{{ number_format($shortAmt, 2) }})</span>
                @elseif ($extraAmt > 0)
                    <span class="text-primary fw-semibold ms-1">(Extra: +৳{{ number_format($extraAmt, 2) }})</span>
                @endif
                @if ($fundRequest->resolvedSourceDisplay())
                    <div><small>Source: {{ $fundRequest->resolvedSourceDisplay() }}</small></div>
                @endif
                @if ($fundRequest->received_at)
                    <div><small>Reported At: {{ $fundRequest->received_at->format('d M Y, h:i A') }}</small></div>
                @endif
                @if ($fundRequest->received_note)
                    <div><small>MR Note: {{ $fundRequest->received_note }}</small></div>
                @endif
                <div class="mt-2">
                    <a href="{{ route('fund-distribution.index') }}" class="btn btn-sm btn-warning">Go to Fund
                        Distribution to Confirm</a>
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
