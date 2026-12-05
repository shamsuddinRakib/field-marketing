@php
    $isSale = ($productDistribution->distribution_type ?? 'specimen') === 'sale';
    $totalQty = (int) $productDistribution->items->sum('quantity');
    $itemCount = $productDistribution->items->count();
@endphp

<style>
    .dist-modal-header,
    .dist-modal-body,
    .dist-modal-footer {
        padding: 16px 24px;
    }
    .dist-items-scroll {
        max-height: min(220px, 32vh);
        overflow-y: auto;
        overflow-x: hidden;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
    }
    .dist-items-scroll::-webkit-scrollbar {
        width: 6px;
    }
    .dist-items-scroll::-webkit-scrollbar-thumb {
        background-color: rgba(100, 116, 139, 0.35);
        border-radius: 4px;
    }
    .dist-items-scroll::-webkit-scrollbar-track {
        background: transparent;
    }
    .dist-items-table {
        width: 100%;
        table-layout: fixed;
        margin-bottom: 0;
    }
    .dist-items-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background-color: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .dist-items-table .dist-col-sl {
        width: 38px;
    }
    .dist-items-table .dist-col-qty {
        width: 72px;
        white-space: nowrap;
    }
    .dist-items-table .dist-col-name {
        word-break: break-word;
        overflow-wrap: anywhere;
    }
    @media (max-width: 575.98px) {
        .dist-modal-header,
        .dist-modal-body,
        .dist-modal-footer {
            padding: 12px 14px;
        }
        .dist-items-scroll {
            max-height: min(175px, 28vh);
        }
    }
</style>

<div class="modal-header dist-modal-header border-bottom">
    <div class="d-flex align-items-center gap-2 min-w-0">
        <span class="w-32-px h-32-px rounded-circle bg-primary-50 text-primary-600 border border-primary-200 d-inline-flex align-items-center justify-content-center flex-shrink-0">
            <iconify-icon icon="solar:box-bold-duotone" class="text-lg"></iconify-icon>
        </span>
        <div class="min-w-0">
            <h5 class="modal-title fw-semibold mb-0 fs-6">Change Distribution Status</h5>
            <small class="text-muted d-block">Distribution #{{ $productDistribution->id }}</small>
        </div>
    </div>
    <button type="button" class="btn-close flex-shrink-0" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<form action="{{ route('product-distribution.updateStatus', $productDistribution->id) }}" method="POST" data-ajax="true"
    class="d-flex flex-column flex-grow-1 overflow-hidden" style="min-height: 0;">
    @csrf
    <div class="modal-body dist-modal-body">
        {{-- Summary Cards --}}
        <div class="row g-2 mb-3">
            <div class="col-12 col-lg-5">
                <div class="p-12 radius-8 border bg-neutral-50 h-100">
                    <small class="text-muted d-block text-xs mb-1">Distributed To</small>
                    <div class="fw-semibold text-sm text-neutral-900 text-break">
                        {{ optional($productDistribution->user)->name ?? ('#' . $productDistribution->user_id) }}
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="p-12 radius-8 border bg-neutral-50 h-100">
                    <small class="text-muted d-block text-xs mb-1">Copy Type</small>
                    <span class="badge {{ $isSale ? 'bg-success-focus text-success-main border border-success' : 'bg-info-focus text-info-main border border-info' }} px-8 py-4 radius-4 text-xs fw-semibold text-wrap">
                        {{ $isSale ? 'Sale Copy' : 'Specimen Copy' }}
                    </span>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-4">
                <div class="p-12 radius-8 border bg-neutral-50 h-100">
                    <small class="text-muted d-block text-xs mb-1">Summary</small>
                    <div class="d-flex flex-wrap align-items-center gap-1 text-sm fw-semibold text-neutral-900">
                        <span>{{ $itemCount }} {{ $itemCount === 1 ? 'Product' : 'Products' }}</span>
                        <span class="text-muted">&bull;</span>
                        <span class="text-primary-600">{{ number_format($totalQty) }} Qty</span>
                    </div>
                </div>
            </div>
            @if (!empty($productDistribution->note))
                <div class="col-12">
                    <div class="px-12 py-8 radius-8 border bg-neutral-50 text-xs text-neutral-700 text-break">
                        <strong class="text-neutral-900">Note:</strong> {{ $productDistribution->note }}
                    </div>
                </div>
            @endif
        </div>

        {{-- Scrollable Products List --}}
        <div class="border radius-8 overflow-hidden mb-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-12 py-8 bg-neutral-50 border-bottom">
                <span class="fw-semibold text-xs text-neutral-800">Selected Products ({{ $itemCount }})</span>
                <span class="badge bg-primary-50 text-primary-600 border border-primary-200 px-8 py-4 radius-4 text-xs fw-semibold">
                    Total Qty: {{ number_format($totalQty) }}
                </span>
            </div>
            <div class="dist-items-scroll">
                <table class="table table-sm table-hover align-middle dist-items-table">
                    <thead>
                        <tr>
                            <th class="ps-12 text-xs text-muted fw-semibold dist-col-sl">#</th>
                            <th class="text-xs text-muted fw-semibold dist-col-name">Product</th>
                            <th class="pe-12 text-end text-xs text-muted fw-semibold dist-col-qty">Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($productDistribution->items as $idx => $item)
                            <tr>
                                <td class="ps-12 text-xs text-muted dist-col-sl">{{ $idx + 1 }}</td>
                                <td class="text-sm text-neutral-800 dist-col-name">
                                    {{ optional($item->product)->name ?? ('#' . $item->product_id) }}
                                </td>
                                <td class="pe-12 text-end dist-col-qty">
                                    <span class="badge bg-light text-neutral-900 border px-8 py-4 radius-4 fw-semibold text-xs">
                                        {{ number_format((int) $item->quantity) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-16 text-sm">No items found</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Stock Ledger Notice --}}
        <div class="alert alert-warning d-flex align-items-start gap-2 py-8 px-12 text-xs radius-8 mb-3" role="alert">
            <iconify-icon icon="solar:danger-triangle-bold-duotone" class="text-lg flex-shrink-0 mt-1"></iconify-icon>
            <div class="min-w-0">
                Delivering will add these quantities to <strong>MR {{ $isSale ? 'Sale Stock' : 'Specimen Stock' }}</strong>
                and write stock ledger entries. This cannot be undone.
            </div>
        </div>

        {{-- Status Selector --}}
        <div>
            <label for="status" class="form-label fw-semibold text-sm mb-2">Select Status</label>
            <select name="status" id="status" class="form-select radius-8">
                <option value="pending" {{ $productDistribution->status === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="delivered" {{ $productDistribution->status === 'delivered' ? 'selected' : '' }}>Delivered</option>
            </select>
        </div>
    </div>

    <div class="modal-footer dist-modal-footer border-top bg-neutral-50 d-flex flex-wrap gap-2 justify-content-end">
        <button type="button" class="btn btn-outline-secondary px-16 py-8 radius-8 flex-fill flex-sm-grow-0" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary px-20 py-8 radius-8 flex-fill flex-sm-grow-0">Update Status</button>
    </div>
</form>
