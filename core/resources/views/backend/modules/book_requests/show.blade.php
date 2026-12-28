<div class="modal-header py-16 px-24" data-modal-key="book-request-show">
    <h5 class="modal-title fw-semibold">Book Request #{{ $bookRequest->id }} Details</h5>
   
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<div class="modal-body px-24 py-16">
    <div class="card mb-16">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <small class="text-muted d-block">Representative</small>
                    <strong>{{ $bookRequest->representative?->user?->name ?? 'N/A' }}</strong>
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Employee ID</small>
                    <strong>{{ $bookRequest->representative?->employee_id ?? 'N/A' }}</strong>
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Phone</small>
                    <span>{{ $bookRequest->phone ?: ($bookRequest->representative?->user?->phone ?: ($bookRequest->representative?->mobile ?: '—')) }}</span>
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Courier Service</small>
                    <strong>{{ $bookRequest->courier_service ?: '—' }}</strong>
                </div>
                <div class="col-md-12">
                    <small class="text-muted d-block">Territory (Upazila / District / Division)</small>
                    @php
                        $locParts = array_filter([
                            $bookRequest->upazila?->upazila_name,
                            $bookRequest->district?->district_name,
                            $bookRequest->division?->name ?? $bookRequest->division?->bn_name,
                        ]);
                    @endphp
                    <span>{{ !empty($locParts) ? implode(', ', $locParts) : '—' }}</span>
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Request Type</small>
                    @if ($bookRequest->request_type === 'sale')
                        <span class="badge text-sm fw-semibold bg-success-600 px-12 py-4 radius-4 text-white">Sale Copy</span>
                    @else
                        <span class="badge text-sm fw-semibold bg-info-600 px-12 py-4 radius-4 text-white">Specimen Copy</span>
                    @endif
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Status</small>
                    @if ($bookRequest->status === 'received')
                        <span class="badge text-sm fw-semibold bg-success-600 px-20 py-9 radius-4 text-white d-inline-flex align-items-center gap-1">
                            <iconify-icon icon="solar:check-circle-bold"></iconify-icon> Received by MR
                        </span>
                    @elseif ($bookRequest->status === 'approved')
                        <span class="badge text-sm fw-semibold bg-primary-600 px-20 py-9 radius-4 text-white">Dispatched / Approved</span>
                    @elseif ($bookRequest->status === 'rejected')
                        <span class="badge text-sm fw-semibold bg-dark-danger-gradient px-20 py-9 radius-4 text-white">Rejected</span>
                    @else
                        <span class="badge text-sm fw-semibold bg-dark-warning-gradient px-20 py-9 radius-4 text-white">Pending</span>
                    @endif
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Date</small>
                    <span>{{ $bookRequest->request_date?->format('d M Y') ?? '—' }}</span>
                </div>
                @if ($bookRequest->received_at)
                    <div class="col-md-6">
                        <small class="text-muted d-block">MR Received At</small>
                        <strong class="text-success">{{ $bookRequest->received_at->format('d M Y, h:i A') }}</strong>
                        @if ($bookRequest->received_note)
                            <div class="text-muted small">Remarks: {{ $bookRequest->received_note }}</div>
                        @endif
                    </div>
                @endif
                <div class="col-12">
                    <small class="text-muted d-block">Note</small>
                    <span>{{ $bookRequest->note ?: '—' }}</span>
                </div>
            </div>
        </div>
    </div>

    <h6 class="mb-12 fw-semibold">Requested Items ({{ $bookRequests->count() }})</h6>
    <table class="table table-sm align-middle">
        <thead class="table-light">
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>Product Code</th>
                <th class="text-end">Qty</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bookRequests as $index => $requestItem)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $requestItem->product?->name ?? ('#' . $requestItem->product_id) }}</td>
                    <td>{{ $requestItem->product?->product_code ?? '—' }}</td>
                    <td class="text-end">{{ number_format((int) $requestItem->quantity) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center text-muted">No products found</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3" class="text-end">Total Quantity</th>
                <th class="text-end">{{ number_format((int) $bookRequests->sum('quantity')) }}</th>
            </tr>
        </tfoot>
    </table>

    <div class="d-flex justify-content-between align-items-center gap-2 mt-16">
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if ($bookRequest->status === 'pending')
                <button type="button"
                    class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1 btn-book-request-distribute"
                    data-url="{{ route('book-request.book-requests.distribute', $bookRequest->id) }}">
                    <iconify-icon icon="solar:box-delivery-bold" class="text-base"></iconify-icon>
                    Distribute Books
                </button>
                <button type="button"
                    class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1 btn-book-request-reject"
                    data-url="{{ route('book-request.book-requests.reject', $bookRequest->id) }}">
                    <iconify-icon icon="solar:close-circle-bold" class="text-base"></iconify-icon>
                    Cancel Request
                </button>
            @elseif ($bookRequest->product_distribution_id)
                <span class="badge bg-success-focus text-success-600 border border-success px-12 py-6 radius-4">
                    Linked to Distribution #{{ $bookRequest->product_distribution_id }}
                </span>
            @endif
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
    </div>
</div>
