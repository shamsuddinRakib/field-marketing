{{-- MODAL HEADER --}}
<div class="modal-header py-16 px-24">
    <h5 class="modal-title fw-semibold">Assignment #{{ $assignSpecimen->id }} Details</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>

{{-- MODAL BODY --}}
<div class="modal-body px-24 py-16">

    @php
        $customerType = $assignSpecimen->teacher_id ? 'teacher' : ($assignSpecimen->library_id ? 'library' : '—');
        $recipientName = $assignSpecimen->teacher_id
            ? optional($assignSpecimen->teacher)->teacher_name ?? '#' . $assignSpecimen->teacher_id
            : ($assignSpecimen->library_id
                ? optional($assignSpecimen->library)->library_name ?? '#' . $assignSpecimen->library_id
                : '—');
    @endphp

    {{-- SUMMARY --}}
    <div class="card mb-16">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <small class="text-muted d-block">Marketing Representative</small>
                    {{-- <strong>{{ optional($assignSpecimen->user)->name ?? ('#' . $assignSpecimen->user_id) }}</strong> --}}
                    <div>
                        <strong>Name:</strong>
                        {{ optional($assignSpecimen->user)->name ?? '#' . $assignSpecimen->user_id }}
                    </div>
                    <div class="text-muted small">
                        <strong>Phone:</strong>
                        {{ optional($assignSpecimen->user)->phone ?? '—' }}
                    </div>
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Status</small>
                    @if ($assignSpecimen->status === 'approved')
                        <span
                            class="badge text-sm fw-semibold bg-dark-success-gradient px-20 py-9 radius-4 text-white">Approved</span>
                    @else
                        <span
                            class="badge text-sm fw-semibold bg-dark-warning-gradient px-20 py-9 radius-4 text-white">Pending</span>
                    @endif
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Recipient Type</small>
                    <strong class="text-capitalize">{{ $customerType }}</strong>
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Visit Type</small>
                    @if ($assignSpecimen->isVisitOnly())
                        <span class="badge text-sm fw-semibold bg-warning-focus text-warning-main px-12 py-6 radius-4">Visit Only (No Product)</span>
                    @else
                        <span class="badge text-sm fw-semibold bg-primary-50 text-primary-600 px-12 py-6 radius-4">With Specimen Product</span>
                    @endif
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Recipient</small>
                    {{-- <strong>{{ $recipientName }}</strong> --}}
                    <div>
                        <strong>Name:</strong>
                        {{ $recipientName }}
                    </div>

                    <div class="text-muted small">
                        <strong>Phone:</strong>
                        @if ($assignSpecimen->teacher_id)
                            {{ optional($assignSpecimen->teacher)->phone ?? '—' }}
                        @elseif ($assignSpecimen->library_id)
                            {{ optional($assignSpecimen->library)->phone ?? '—' }}
                        @else
                            —
                        @endif
                    </div>
                </div>
                @if ($assignSpecimen->teacher_id)
                    <div class="col-md-6">
                        <small class="text-muted d-block">Institution</small>
                        <span>{{ $assignSpecimen->teacher?->institution?->institution_name ?? '—' }}</span>
                    </div>
                    <div class="col-md-6">
                        <small class="text-muted d-block">Type</small>
                        <span class="badge text-sm fw-semibold bg-primary px-12 py-6 radius-4 text-capitalize">
                            {{ $assignSpecimen->assign_inst_type ?? '—' }}
                        </span>
                    </div>
                @endif
                @php
                    $upzName = $assignSpecimen->upazila?->upazila_name ?? ($assignSpecimen->teacher?->upazila?->upazila_name ?? ($assignSpecimen->teacher?->institution?->upazila?->upazila_name ?? ($assignSpecimen->library?->upazila?->upazila_name ?? '')));
                    $distName = $assignSpecimen->district?->district_name ?? ($assignSpecimen->teacher?->district?->district_name ?? ($assignSpecimen->teacher?->institution?->district?->district_name ?? ($assignSpecimen->library?->district?->district_name ?? '')));
                    $divName = $assignSpecimen->division?->name ?? ($assignSpecimen->division?->bn_name ?? ($assignSpecimen->teacher?->division?->name ?? ($assignSpecimen->teacher?->division?->bn_name ?? ($assignSpecimen->library?->division?->name ?? ''))));
                    $locText = implode(', ', array_filter([$upzName, $distName, $divName]));
                    $addrText = $assignSpecimen->address ?: ($assignSpecimen->teacher?->address ?: ($assignSpecimen->teacher?->institution?->address ?: ($assignSpecimen->library?->address ?? '')));
                @endphp
                <div class="col-md-6">
                    <small class="text-muted d-block">Location</small>
                    <span>{{ $locText ?: '—' }}</span>
                </div>
                @if ($addrText)
                    <div class="col-md-6">
                        <small class="text-muted d-block">Address</small>
                        <span>{{ $addrText }}</span>
                    </div>
                @endif
                <div class="col-md-6">
                    <small class="text-muted d-block">Note</small>
                    <span>{{ $assignSpecimen->note ?? '—' }}</span>
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Attachment</small>
                    @if (!empty($assignSpecimen->attachment))
                        <a href="{{ asset($assignSpecimen->attachment) }}" target="_blank"
                            class="d-inline-flex align-items-center gap-1 text-primary text-decoration-none">
                            <iconify-icon icon="mdi:file-download-outline"></iconify-icon>
                            <span>View Attachment</span>
                        </a>
                    @else
                        <span>—</span>
                    @endif
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Visit Date</small>
                    <span>{{ $assignSpecimen->visit_date ? \Illuminate\Support\Carbon::parse($assignSpecimen->visit_date)->format('d M Y') : ($assignSpecimen->created_at?->format('d M Y') ?? '—') }}</span>
                </div>
                @if ($assignSpecimen->latitude && $assignSpecimen->longitude)
                    <div class="col-md-6">
                        <small class="text-muted d-block">GPS Location</small>
                        <a href="https://www.google.com/maps?q={{ $assignSpecimen->latitude }},{{ $assignSpecimen->longitude }}" target="_blank" class="text-primary d-inline-flex align-items-center gap-1">
                            <iconify-icon icon="solar:map-point-bold" class="text-danger"></iconify-icon>
                            <span>{{ number_format((float) $assignSpecimen->latitude, 6) }}, {{ number_format((float) $assignSpecimen->longitude, 6) }}</span>
                            <iconify-icon icon="solar:square-top-down-outline" class="text-xs"></iconify-icon>
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ITEMS --}}
    @if ($assignSpecimen->isVisitOnly() && $assignSpecimen->items->isEmpty())
        <div class="alert alert-light border text-muted text-sm mb-0">
            <strong>Visit Only (No Product):</strong> Representative visited for meeting / discussion without assigning any specimen products.
        </div>
    @else
        <h6 class="mb-12 fw-semibold">Specimen Products ({{ $assignSpecimen->items->count() }})</h6>
        <table class="table table-sm align-middle">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Product</th>
                    <th class="text-end">Qty</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($assignSpecimen->items as $idx => $item)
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
                    <th colspan="2" class="text-end">Total Quantity</th>
                    <th class="text-end">{{ number_format((int) $assignSpecimen->items->sum('quantity')) }}</th>
                </tr>
            </tfoot>
        </table>
    @endif

    <div class="d-flex justify-content-end gap-2 mt-16">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
    </div>

</div>
