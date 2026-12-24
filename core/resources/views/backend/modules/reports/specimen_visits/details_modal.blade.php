<style>
    .specimen-modal-table td,
    .specimen-modal-table th {
        vertical-align: middle !important;
        padding: 10px 14px !important;
    }

    .specimen-modal-table .badge {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        height: auto !important;
        min-height: 24px !important;
        max-height: 28px !important;
        width: auto !important;
        max-width: fit-content !important;
        padding: 4px 10px !important;
        line-height: 1.2 !important;
        font-size: 12px !important;
        box-sizing: border-box !important;
    }
</style>

<div class="modal-header border-bottom px-24 py-16">
    <div>
        <h5 class="modal-title fw-bold mb-1 d-flex align-items-center gap-2">
            <span>{{ $user->name }}</span>
            @if (!empty($mr->employee_id))
                <span class="badge bg-primary-50 text-primary-600 fw-semibold fs-6"
                    style="display: inline-flex !important; align-items: center !important; height: 24px !important; max-height: 24px !important; width: auto !important; padding: 2px 8px !important;">{{ $mr->employee_id }}</span>
            @endif
        </h5>
        <div class="text-xs text-secondary-light d-flex flex-wrap gap-3">
            @if (!empty($user->phone))
                <span>Phone: <strong>{{ $user->phone }}</strong></span>
            @endif
            <span>Period: <strong>{{ $filters['period_label'] }}</strong> ({{ $filters['start_date'] }} to
                {{ $filters['end_date'] }})</span>
            <span>Target: <strong>{{ ucfirst($filters['type']) }}</strong></span>
            <span>Mode:
                <strong>{{ ($filters['visit_type'] ?? 'all') === 'visit_only' ? 'Visit Only' : (($filters['visit_type'] ?? 'all') === 'specimen' ? 'With Product' : 'All') }}</strong></span>
            <span>Status: <strong>{{ ucfirst($filters['status']) }}</strong></span>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<div class="modal-body p-24">
    {{-- Mini Totals Bar --}}
    <div class="row g-2 mb-20">
        <div class="col-md col-6">
            <div class="p-12 radius-8 border bg-light text-center h-100">
                <div class="text-xs text-secondary-light mb-1">Unique Teachers</div>
                <div class="fs-5 fw-bold text-info-main">{{ (int) $totals['unique_teachers'] }}</div>
            </div>
        </div>
        <div class="col-md col-6">
            <div class="p-12 radius-8 border bg-light text-center h-100">
                <div class="text-xs text-secondary-light mb-1">Unique Libraries</div>
                <div class="fs-5 fw-bold text-lilac-600">{{ (int) $totals['unique_libraries'] }}</div>
            </div>
        </div>
        <div class="col-md col-6">
            <div class="p-12 radius-8 border bg-light text-center h-100">
                <div class="text-xs text-secondary-light mb-1">Total Unique Counted</div>
                <div class="fs-5 fw-bold text-success-main">{{ (int) $totals['total_unique'] }}</div>
            </div>
        </div>
        <div class="col-md col-6">
            <div class="p-12 radius-8 border bg-light text-center h-100">
                <div class="text-xs text-secondary-light mb-1">Actual Visits (Raw)</div>
                <div class="fs-5 fw-bold text-primary-light">{{ (int) $totals['total_raw'] }}</div>
            </div>
        </div>
        <div class="col-md col-12">
            <div class="p-12 radius-8 border bg-light text-center h-100">
                <div class="text-xs text-secondary-light mb-1">Books Distributed</div>
                <div class="fs-5 fw-bold text-primary-main">{{ (int) $totals['total_books'] }} copies</div>
            </div>
        </div>
    </div>

    @if ($items->isEmpty())
        <div class="alert alert-light border text-center py-4 mb-0">
            No specimen assignments or visits found for this representative under the selected filters.
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0 specimen-modal-table">
                <thead class="table-light">
                    <tr>
                        <th style="width: 45px;" class="text-center">#</th>
                        <th style="width: 100px;" class="text-center">Type</th>
                        <th>Teacher / Library Target</th>
                        <th>Quarters Visited</th>
                        <th class="text-center" style="width: 120px;">Raw Visits</th>
                        <th class="text-center" style="width: 120px;">Unique Count</th>
                        <th class="text-center" style="width: 120px;">Books Given</th>
                        <th style="width: 140px;">Last Visit</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $index => $item)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center align-items-center">
                                    @if ($item->visit_type === 'teacher')
                                        <span class="badge bg-info-focus text-info-main radius-4 fw-semibold"
                                            style="display: inline-flex !important; align-items: center !important; justify-content: center !important; height: 26px !important; max-height: 26px !important; width: auto !important; padding: 4px 10px !important; font-size: 12px !important; line-height: 1 !important;">Teacher</span>
                                    @else
                                        <span class="badge bg-lilac-100 text-lilac-600 radius-4 fw-semibold"
                                            style="display: inline-flex !important; align-items: center !important; justify-content: center !important; height: 26px !important; max-height: 26px !important; width: auto !important; padding: 4px 10px !important; font-size: 12px !important; line-height: 1 !important;">Library</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold text-primary-light">{{ $item->target_name }}</div>
                                @if (!empty($item->owner_name))
                                    <div class="text-xs text-primary-600">Owner: {{ $item->owner_name }}</div>
                                @endif
                                @if (!empty($item->extra_info) || !empty($item->phone))
                                    <div class="text-xs text-secondary-light">
                                        {{ $item->extra_info ?: '' }}{{ !empty($item->extra_info) && !empty($item->phone) ? ' • ' : '' }}{{ $item->phone ?: '' }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex flex-wrap align-items-center gap-1">
                                    @foreach (array_filter(array_map('trim', explode(',', (string) $item->quarters_visited))) as $qLabel)
                                        <span class="badge bg-neutral-200 text-neutral-700 fw-medium radius-4"
                                            style="display: inline-flex !important; align-items: center !important; justify-content: center !important; height: 24px !important; max-height: 24px !important; width: auto !important; padding: 3px 8px !important; font-size: 11px !important; line-height: 1 !important;">{{ $qLabel }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="fw-semibold">{{ (int) $item->raw_visits }}</span>
                                <div class="text-xs text-secondary-light">
                                    Prod: {{ (int) ($item->specimen_raw_visits ?? 0) }} | Visit:
                                    {{ (int) ($item->visit_only_raw_visits ?? 0) }}
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center align-items-center">
                                    <span class="badge bg-success-focus text-success-main radius-4 fw-bold"
                                        style="display: inline-flex !important; align-items: center !important; justify-content: center !important; height: 26px !important; max-height: 26px !important; min-width: 28px !important; width: auto !important; padding: 4px 10px !important; font-size: 13px !important; line-height: 1 !important;">
                                        {{ (int) $item->unique_visits }}
                                    </span>
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center align-items-center">
                                    <span class="badge bg-primary-50 text-primary-600 radius-4 fw-bold"
                                        style="display: inline-flex !important; align-items: center !important; justify-content: center !important; height: 26px !important; max-height: 26px !important; width: auto !important; padding: 4px 10px !important; font-size: 12px !important; line-height: 1 !important;">
                                        {{ (int) $item->books_given }} copies
                                    </span>
                                </div>
                            </td>
                            <td class="text-xs text-secondary-light">
                                <div>
                                    {{ $item->last_visit_at ? \Illuminate\Support\Carbon::parse($item->last_visit_at)->format('d M Y') : '—' }}
                                </div>
                                @if (!empty($item->latitude) && !empty($item->longitude))
                                    <a href="https://www.google.com/maps?q={{ $item->latitude }},{{ $item->longitude }}"
                                        target="_blank"
                                        class="text-danger-main d-inline-flex align-items-center gap-1 mt-1 text-xs">
                                        <iconify-icon icon="solar:map-point-bold"></iconify-icon>
                                        <span>GPS Pin</span>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="mt-16 p-12 radius-8 bg-primary-50 text-xs text-primary-light">
        <strong>Quarter Counting Rule:</strong> Multiple specimen deliveries by this representative to the same Teacher
        or Library within the same 3-month calendar quarter (Q1: Jan–Mar, Q2: Apr–Jun, Q3: Jul–Sep, Q4: Oct–Dec) count
        as <strong>1 unique visit</strong>. Deliveries in separate quarters automatically count as fresh quarterly
        visits.
    </div>
</div>

<div class="modal-footer border-top px-24 py-12">
    <button type="button" id="btnPrintSpecimenDetails"
        class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
        <i class="ri-printer-line text-lg"></i>
        Print Details
    </button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
</div>

@php
    $printItems = $items
        ->values()
        ->map(function ($item, $index) {
            $target = $item->target_name;
            if (!empty($item->owner_name)) {
                $target .= ' (Owner: ' . $item->owner_name . ')';
            }
            $lastDate = $item->last_visit_at
                ? \Illuminate\Support\Carbon::parse($item->last_visit_at)->format('d M Y')
                : '—';

            return [
                ['text' => $index + 1, 'align' => 'center'],
                [
                    'text' => $item->visit_type === 'teacher' ? 'Teacher' : 'Library',
                    'align' => 'center',
                    'className' => 'fw-bold',
                ],
                ['text' => $target, 'align' => 'left', 'className' => 'fw-bold'],
                ['text' => $item->quarters_visited ?: '—', 'align' => 'center'],
                [
                    'text' =>
                        (int) $item->raw_visits .
                        ' (Prod: ' .
                        (int) ($item->specimen_raw_visits ?? 0) .
                        ' | Visit: ' .
                        (int) ($item->visit_only_raw_visits ?? 0) .
                        ')',
                    'align' => 'center',
                ],
                ['text' => (int) $item->unique_visits, 'align' => 'center', 'className' => 'fw-bold'],
                ['text' => (int) $item->books_given . ' copies', 'align' => 'center'],
                ['text' => $lastDate, 'align' => 'center'],
            ];
        })
        ->all();

    $specPrintPayload = [
        'title' =>
            'Specimen Visit Details — ' . $user->name . (!empty($mr->employee_id) ? ' (' . $mr->employee_id . ')' : ''),
        'subtitle' =>
            'Period: ' .
            ($filters['period_label'] ?? '') .
            ' (' .
            ($filters['start_date'] ?? '') .
            ' to ' .
            ($filters['end_date'] ?? '') .
            ') | Target: ' .
            ucfirst($filters['type'] ?? 'all'),
        'orientation' => 'landscape',
        'columns' => [
            '#',
            'Type',
            'Teacher / Library Target',
            'Quarters Visited',
            'Raw Visits',
            'Unique Count',
            'Books Given',
            'Last Visit',
        ],
        'rows' => $printItems,
        'footerRows' => [
            [
                ['text' => 'Total:', 'colspan' => 4, 'align' => 'right'],
                ['text' => (int) $totals['total_raw'], 'align' => 'center'],
                ['text' => (int) $totals['total_unique'], 'align' => 'center'],
                ['text' => (int) $totals['total_books'] . ' copies', 'align' => 'center'],
                ['text' => ''],
            ],
        ],
        'note' =>
            'Quarter Counting Rule: Multiple specimen deliveries to the same Teacher or Library within the same 3-month calendar quarter count as 1 unique visit.',
    ];
@endphp

<script>
    (function() {
        const specPayload = @json($specPrintPayload);
        $('#btnPrintSpecimenDetails').off('click').on('click', function() {
            if (window.ReportPrint) {
                window.ReportPrint.print(specPayload);
            }
        });
    })();
</script>

@php
    $printItems = $items
        ->values()
        ->map(function ($item, $index) {
            $target = $item->target_name;
            if (!empty($item->owner_name)) {
                $target .= ' (Owner: ' . $item->owner_name . ')';
            }
            $lastDate = $item->last_visit_at
                ? \Illuminate\Support\Carbon::parse($item->last_visit_at)->format('d M Y')
                : '—';

            return [
                ['text' => $index + 1, 'align' => 'center'],
                [
                    'text' => $item->visit_type === 'teacher' ? 'Teacher' : 'Library',
                    'align' => 'center',
                    'className' => 'fw-bold',
                ],
                ['text' => $target, 'align' => 'left', 'className' => 'fw-bold'],
                ['text' => $item->quarters_visited ?: '—', 'align' => 'center'],
                [
                    'text' =>
                        (int) $item->raw_visits .
                        ' (Prod: ' .
                        (int) ($item->specimen_raw_visits ?? 0) .
                        ' | Visit: ' .
                        (int) ($item->visit_only_raw_visits ?? 0) .
                        ')',
                    'align' => 'center',
                ],
                ['text' => (int) $item->unique_visits, 'align' => 'center', 'className' => 'fw-bold'],
                ['text' => (int) $item->books_given . ' copies', 'align' => 'center'],
                ['text' => $lastDate, 'align' => 'center'],
            ];
        })
        ->all();

    $specPrintPayload = [
        'title' =>
            'Specimen Visit Details — ' . $user->name . (!empty($mr->employee_id) ? ' (' . $mr->employee_id . ')' : ''),
        'subtitle' =>
            'Period: ' .
            ($filters['period_label'] ?? '') .
            ' (' .
            ($filters['start_date'] ?? '') .
            ' to ' .
            ($filters['end_date'] ?? '') .
            ') | Target: ' .
            ucfirst($filters['type'] ?? 'all'),
        'orientation' => 'landscape',
        'columns' => [
            '#',
            'Type',
            'Teacher / Library Target',
            'Quarters Visited',
            'Raw Visits',
            'Unique Count',
            'Books Given',
            'Last Visit',
        ],
        'rows' => $printItems,
        'footerRows' => [
            [
                ['text' => 'Total:', 'colspan' => 4, 'align' => 'right'],
                ['text' => (int) $totals['total_raw'], 'align' => 'center'],
                ['text' => (int) $totals['total_unique'], 'align' => 'center'],
                ['text' => (int) $totals['total_books'] . ' copies', 'align' => 'center'],
                ['text' => ''],
            ],
        ],
        'note' =>
            'Quarter Counting Rule: Multiple specimen deliveries to the same Teacher or Library within the same 3-month calendar quarter count as 1 unique visit.',
    ];
@endphp

<script>
    (function() {
        const specPayload = @json($specPrintPayload);
        $('#btnPrintSpecimenDetails').off('click').on('click', function() {
            if (window.ReportPrint) {
                window.ReportPrint.print(specPayload);
            }
        });
    })();
</script>
