<div class="modal-header">
    <p class="modal-title fw-bold text-xl">Change Fund Request Status</p>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form action="{{ route('fund-request.updateStatus', $fundRequest->id) }}" method="POST" data-ajax="true">
    @csrf
    <div class="modal-body">
        <div class="mb-3">
            <label for="status" class="form-label fw-semibold">Select Status</label>
            <select name="status" id="status" class="form-select">
                <option value="pending" {{ $fundRequest->status == 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="approved" {{ $fundRequest->status == 'approved' ? 'selected' : '' }}>Approved / Disbursed</option>
                <option value="received" {{ $fundRequest->status == 'received' ? 'selected' : '' }}>Received by MR</option>
                <option value="rejected" {{ $fundRequest->status == 'rejected' ? 'selected' : '' }}>Rejected</option>
            </select>
            <div class="alert alert-info py-2 px-3 mt-3 mb-0 text-xs">
                <i class="ri-information-line me-1"></i>
                <strong>Note:</strong> Approving this requisition queues it into <strong>Fund Distribution</strong> for cash/bank disbursement. Funds will be credited to MR's current fund when MR confirms receipt (or marked Delivered).
            </div>
            @if ($fundRequest->received_at)
                <div class="alert alert-success py-2 px-3 mt-2 mb-0 text-xs">
                    <i class="ri-checkbox-circle-line me-1"></i>
                    <strong>MR Received At:</strong> {{ $fundRequest->received_at->format('d M Y, h:i A') }}
                    @if ($fundRequest->received_note)
                        <div><small>Note: {{ $fundRequest->received_note }}</small></div>
                    @endif
                </div>
            @endif
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-dark" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-info">Update Status</button>
    </div>
</form>
