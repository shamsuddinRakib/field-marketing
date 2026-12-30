<div class="modal-header py-16 px-24">
    <h5 class="modal-title fw-semibold">
        Student Gift #{{ $studentGift->id }}
        <span class="bg-info-focus text-info-600 border border-info-main ms-2 text-xs px-8 py-4 radius-4 fw-medium">Specimen Gift</span>
    </h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body px-24 py-16">
    @php
        $customer = $studentGift->customer;
        $cls = $customer?->courseClass?->name ?? '—';
        $inst = $customer?->institution?->institution_name ?? '—';
    @endphp

    <div class="card mb-16">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <small class="text-muted d-block">Marketing Representative</small>
                    <strong>{{ optional($studentGift->user)->name ?? '#' . $studentGift->user_id }}</strong>
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Date</small>
                    <span>{{ $studentGift->created_at?->format('d M Y, h:i A') ?? '—' }}</span>
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Student Name</small>
                    <strong>{{ $studentGift->customerName() }}</strong>
                    @if ($studentGift->customerPhone() !== '—')
                        <div class="text-xs text-muted"><i class="ri-phone-line"></i> {{ $studentGift->customerPhone() }}</div>
                    @endif
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Class / Institution</small>
                    <span>Class: <strong>{{ $cls }}</strong> | Institution: {{ $inst }}</span>
                </div>
                @if (!empty($customer?->address))
                    <div class="col-md-6">
                        <small class="text-muted d-block">Address</small>
                        <span>{{ $customer->address }}</span>
                    </div>
                @endif
                <div class="col-md-6">
                    <small class="text-muted d-block">Note</small>
                    <span>{{ $studentGift->note ?: '—' }}</span>
                </div>
            </div>
        </div>
    </div>

    <h6 class="mb-12 fw-semibold">Gifted Books ({{ $studentGift->items->count() }})</h6>
    <table class="table table-sm align-middle">
        <thead class="table-light">
            <tr>
                <th>#</th>
                <th>Product</th>
                <th class="text-end">Qty</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($studentGift->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ optional($item->product)->name ?? '#' . $item->product_id }}</td>
                    <td class="text-end">{{ number_format((int) $item->quantity) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="text-center text-muted">No items found</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="2" class="text-end">Total Gifted Qty:</th>
                <th class="text-end">{{ number_format((int) $studentGift->items->sum('quantity')) }} pcs</th>
            </tr>
        </tfoot>
    </table>
</div>

<div class="modal-footer px-24 py-12">
    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
</div>
