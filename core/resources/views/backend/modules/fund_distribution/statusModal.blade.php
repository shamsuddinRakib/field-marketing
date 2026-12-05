<div class="modal-header">
    <p class="modal-title fw-bold text-xl">Change Fund Distribution Status</p>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form action="{{ route('fund-distribution.updateStatus', $fundDistribution->id) }}" method="POST" data-ajax="true">
    @csrf
    <div class="modal-body">
        <div class="mb-3">
            <label for="status" class="form-label fw-semibold">Select Status</label>
            @php $distStatus = $fundDistribution->status ?: 'pending'; @endphp
            <select name="status" id="status" class="form-select">
                <option value="pending" {{ $distStatus == 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="delivered" {{ $distStatus == 'delivered' ? 'selected' : '' }}>Delivered</option>
            </select>
            <div class="alert alert-success py-2 px-3 mt-3 mb-0 text-xs">
                <i class="ri-check-double-line me-1"></i>
                <strong>Notice:</strong> Marking status as <strong>Delivered</strong> confirms disbursement and will credit <strong>৳{{ number_format($fundDistribution->amount, 2) }}</strong> to the representative's Current Fund.
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-dark" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-info">Update Status</button>
    </div>
</form>
