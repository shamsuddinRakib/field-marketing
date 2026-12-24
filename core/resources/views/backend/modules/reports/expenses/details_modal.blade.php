<style>
    .expense-modal-table td,
    .expense-modal-table th {
        vertical-align: middle !important;
        padding: 9px 12px !important;
    }

    .expense-modal-table .badge {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        height: auto !important;
        min-height: 22px !important;
        padding: 3px 8px !important;
        line-height: 1.2 !important;
        font-size: 11px !important;
    }
</style>

<div class="modal-header border-bottom px-24 py-16">
    <div>
        <h5 class="modal-title fw-bold mb-1 d-flex align-items-center gap-2">
            <span>{{ $user->name }}</span>
            @if (!empty($mr->employee_id))
                <span class="badge bg-primary-50 text-primary-600 fw-semibold fs-6"
                    style="display: inline-flex !important; align-items: center !important; height: 24px !important; padding: 2px 8px !important;">
                    {{ $mr->employee_id }}
                </span>
            @endif
        </h5>
        <div class="text-xs text-secondary-light d-flex flex-wrap gap-3">
            @if (!empty($user->phone))
                <span>Phone: <strong>{{ $user->phone }}</strong></span>
            @endif
            <span>Period: <strong>{{ $filters['period_label'] ?? 'All Time' }}</strong></span>
            <span>Status: <strong>{{ ucfirst($filters['status'] ?? 'all') }}</strong></span>
            @if (!empty($filters['category_name']))
                <span>Category: <strong>{{ $filters['category_name'] }}</strong></span>
            @endif
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<div class="modal-body p-24">
    {{-- 4 Mini KPI Summary Cards --}}
    <div class="row g-2 mb-20">
        <div class="col-md col-6">
            <div class="p-12 radius-8 border bg-light text-center h-100">
                <div class="text-xs text-secondary-light mb-1">Posted Expense</div>
                <div class="fs-5 fw-bold text-danger-main">৳ {{ number_format($totals['posted_amount'], 2) }}</div>
                <div class="text-xs text-muted">{{ $totals['posted_count'] }} entries</div>
            </div>
        </div>
        <div class="col-md col-6">
            <div class="p-12 radius-8 border bg-light text-center h-100">
                <div class="text-xs text-secondary-light mb-1">Draft / Pending</div>
                <div class="fs-5 fw-bold text-warning-main">৳ {{ number_format($totals['draft_amount'], 2) }}</div>
                <div class="text-xs text-muted">{{ $totals['draft_count'] }} entries</div>
            </div>
        </div>
        <div class="col-md col-6">
            <div class="p-12 radius-8 border bg-light text-center h-100">
                <div class="text-xs text-secondary-light mb-1">Fund Received (Period)</div>
                <div class="fs-5 fw-bold text-info-main">৳ {{ number_format($totals['fund_received'], 2) }}</div>
                <div class="text-xs text-muted">{{ $totals['fund_count'] }} distributions</div>
            </div>
        </div>
        <div class="col-md col-6">
            <div class="p-12 radius-8 border bg-light text-center h-100">
                <div class="text-xs text-secondary-light mb-1">Live Fund Balance</div>
                <div class="fs-5 fw-bold text-success-main">৳ {{ number_format($totals['current_fund_balance'], 2) }}</div>
                <div class="text-xs text-muted">Remaining in hand</div>
            </div>
        </div>
    </div>

    {{-- Tabs --}}
    <ul class="nav nav-tabs mb-16" id="expenseDetailTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active fw-medium text-sm" id="exp-cat-tab" data-bs-toggle="tab" data-bs-target="#tabExpCategories" type="button" role="tab">
                <iconify-icon icon="solar:pie-chart-2-outline" class="me-1"></iconify-icon>
                Category Breakdown ({{ $categoryBreakdown->count() }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-medium text-sm" id="exp-list-tab" data-bs-toggle="tab" data-bs-target="#tabExpEntries" type="button" role="tab">
                <iconify-icon icon="solar:bill-list-outline" class="me-1"></iconify-icon>
                Expense Entries ({{ $expenses->count() }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-medium text-sm" id="exp-fund-tab" data-bs-toggle="tab" data-bs-target="#tabExpFunds" type="button" role="tab">
                <iconify-icon icon="solar:hand-money-outline" class="me-1"></iconify-icon>
                Fund Received ({{ $fundDistributions->count() }})
            </button>
        </li>
    </ul>

    <div class="tab-content" id="expenseDetailTabContent">
        {{-- TAB 1: CATEGORY BREAKDOWN --}}
        <div class="tab-pane fade show active" id="tabExpCategories" role="tabpanel">
            @if ($categoryBreakdown->isEmpty())
                <div class="alert alert-light border text-center py-4 mb-0">
                    No category-wise expense records found for this representative in the selected period.
                </div>
            @else
                @php
                    $catGrandTotal = max(0.01, (float) $categoryBreakdown->sum('total_amount'));
                @endphp
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0 expense-modal-table">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;" class="text-center">#</th>
                                <th>Expense Category</th>
                                <th class="text-center" style="width: 110px;">Items</th>
                                <th class="text-end" style="width: 140px;">Posted Amount</th>
                                <th class="text-end" style="width: 140px;">Draft Amount</th>
                                <th class="text-end" style="width: 150px;">Total Amount</th>
                                <th class="text-center" style="width: 90px;">Share</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($categoryBreakdown as $idx => $cat)
                                @php
                                    $sharePct = round(((float) $cat->total_amount / $catGrandTotal) * 100, 1);
                                @endphp
                                <tr>
                                    <td class="text-center text-muted">{{ $idx + 1 }}</td>
                                    <td class="fw-semibold">{{ $cat->category_name }}</td>
                                    <td class="text-center">
                                        <span class="badge bg-info-50 text-info-600 fw-semibold">{{ (int) $cat->item_count }}</span>
                                    </td>
                                    <td class="text-end text-danger-main fw-semibold">৳ {{ number_format((float) $cat->posted_amount, 2) }}</td>
                                    <td class="text-end text-warning-main">৳ {{ number_format((float) $cat->draft_amount, 2) }}</td>
                                    <td class="text-end fw-bold text-primary-main">৳ {{ number_format((float) $cat->total_amount, 2) }}</td>
                                    <td class="text-center text-xs fw-semibold">{{ $sharePct }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="2" class="text-end">Total:</td>
                                <td class="text-center">{{ (int) $categoryBreakdown->sum('item_count') }}</td>
                                <td class="text-end text-danger-main">৳ {{ number_format((float) $categoryBreakdown->sum('posted_amount'), 2) }}</td>
                                <td class="text-end text-warning-main">৳ {{ number_format((float) $categoryBreakdown->sum('draft_amount'), 2) }}</td>
                                <td class="text-end text-primary-main">৳ {{ number_format((float) $categoryBreakdown->sum('total_amount'), 2) }}</td>
                                <td class="text-center">100%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>

        {{-- TAB 2: EXPENSE ENTRIES --}}
        <div class="tab-pane fade" id="tabExpEntries" role="tabpanel">
            @if ($expenses->isEmpty())
                <div class="alert alert-light border text-center py-4 mb-0">
                    No expense entries recorded for this representative during the selected period.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0 expense-modal-table">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 85px;">Ref / #</th>
                                <th style="width: 110px;">Date</th>
                                <th>Title &amp; Categories</th>
                                <th>Route / Details</th>
                                <th class="text-center" style="width: 100px;">Status</th>
                                <th class="text-end" style="width: 130px;">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($expenses as $exp)
                                @php
                                    $statusBadge = match ($exp->status) {
                                        'posted'    => '<span class="badge bg-success-focus text-success-main">Posted</span>',
                                        'cancelled' => '<span class="badge bg-danger-focus text-danger-main">Cancelled</span>',
                                        default     => '<span class="badge bg-warning-focus text-warning-main">Draft</span>',
                                    };
                                    $expDate = $exp->expense_date
                                        ? \Illuminate\Support\Carbon::parse($exp->expense_date)->format('d M Y')
                                        : ($exp->created_at?->format('d M Y') ?? '—');
                                @endphp
                                <tr>
                                    <td>
                                        <strong>#{{ $exp->id }}</strong>
                                        @if (!empty($exp->invoice_no) || !empty($exp->reference))
                                            <div class="text-xs text-muted">{{ $exp->invoice_no ?: $exp->reference }}</div>
                                        @endif
                                    </td>
                                    <td class="text-xs">{{ $expDate }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $exp->name ?: 'Expense Entry' }}</div>
                                        @if ($exp->items->isNotEmpty())
                                            <div class="mt-1">
                                                @foreach ($exp->items as $it)
                                                    <div class="text-xs text-secondary-light">
                                                        • {{ $it->category?->name ?? 'Category' }}:
                                                        <strong>৳{{ number_format((float) $it->amount, 2) }}</strong>
                                                        @if (!empty($it->from_location) || !empty($it->to_location))
                                                            <span class="text-primary-600">({{ $it->from_location ?: '—' }} → {{ $it->to_location ?: '—' }})</span>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-xs text-secondary-light">
                                        @if (!empty($exp->from_location) || !empty($exp->to_location))
                                            <div class="fw-medium text-dark">{{ $exp->from_location ?: '—' }} → {{ $exp->to_location ?: '—' }}</div>
                                        @endif
                                        @if (!empty($exp->description))
                                            <div>{{ \Illuminate\Support\Str::limit($exp->description, 80) }}</div>
                                        @endif
                                    </td>
                                    <td class="text-center">{!! $statusBadge !!}</td>
                                    <td class="text-end fw-bold text-primary-main">৳ {{ number_format((float) $exp->total_amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- TAB 3: FUND RECEIVED --}}
        <div class="tab-pane fade" id="tabExpFunds" role="tabpanel">
            @if ($fundDistributions->isEmpty())
                <div class="alert alert-light border text-center py-4 mb-0">
                    No delivered fund distributions found for this representative during the selected period.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0 expense-modal-table">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 75px;">Dist #</th>
                                <th style="width: 120px;">Received At</th>
                                <th>Collection Source</th>
                                <th>Note</th>
                                <th class="text-end" style="width: 130px;">Assigned</th>
                                <th class="text-end" style="width: 140px;">Received</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($fundDistributions as $fd)
                                <tr>
                                    <td><strong>#{{ $fd->id }}</strong></td>
                                    <td class="text-xs">
                                        {{ ($fd->received_at ?? $fd->created_at)?->format('d M Y') ?? '—' }}
                                    </td>
                                    <td>
                                        <span class="fw-medium">{{ $fd->resolvedSourceDisplay() ?: 'Direct / Admin' }}</span>
                                    </td>
                                    <td class="text-xs text-secondary-light">{{ $fd->note ?: '—' }}</td>
                                    <td class="text-end text-muted">৳ {{ number_format((float) $fd->amount, 2) }}</td>
                                    <td class="text-end fw-bold text-success-main">৳ {{ number_format($fd->effectiveReceivedAmount(), 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="5" class="text-end">Total Received in Period:</td>
                                <td class="text-end text-success-main">৳ {{ number_format($totals['fund_received'], 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="modal-footer border-top px-24 py-12">
    <button type="button" id="btnPrintExpenseDetails"
        class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
        <i class="ri-printer-line text-lg"></i>
        Print Details
    </button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
</div>

@php
    $expBaseTitle = 'Expense & Fund Details — ' . $user->name . (!empty($mr->employee_id) ? ' (' . $mr->employee_id . ')' : '');
    $expBaseSub   = 'Period: ' . ($filters['period_label'] ?? 'All Time') . ' | Status: ' . ucfirst($filters['status'] ?? 'all');

    $catGrandTotalForPrint = max(0.01, (float) $categoryBreakdown->sum('total_amount'));
    $printCatRows = $categoryBreakdown->values()->map(function ($cat, $idx) use ($catGrandTotalForPrint) {
        $sharePct = round(((float) ($cat->total_amount ?? 0) / $catGrandTotalForPrint) * 100, 1);
        return [
            ['text' => $idx + 1, 'align' => 'center'],
            ['text' => $cat->category_name ?? 'Uncategorized', 'align' => 'left', 'className' => 'fw-bold'],
            ['text' => (int) ($cat->item_count ?? 0), 'align' => 'center'],
            ['text' => '৳ ' . number_format((float) ($cat->posted_amount ?? 0), 2), 'align' => 'right'],
            ['text' => '৳ ' . number_format((float) ($cat->draft_amount ?? 0), 2), 'align' => 'right'],
            ['text' => '৳ ' . number_format((float) ($cat->total_amount ?? 0), 2), 'align' => 'right', 'className' => 'fw-bold'],
            ['text' => $sharePct . '%', 'align' => 'center'],
        ];
    })->all();

    $printExpRows = $expenses->values()->map(function ($exp) {
        $itemsSummary = $exp->items->map(function ($it) {
            $loc = (!empty($it->from_location) || !empty($it->to_location))
                ? ' (' . ($it->from_location ?: '—') . ' → ' . ($it->to_location ?: '—') . ')'
                : '';
            return ($it->category?->name ?? 'Category') . ': ৳' . number_format((float) $it->amount, 2) . $loc;
        })->implode(' | ');
        $routeNote = trim(($exp->from_location || $exp->to_location ? ($exp->from_location ?: '—') . ' → ' . ($exp->to_location ?: '—') . ' ' : '') . ($exp->description ?: ''));
        return [
            ['text' => '#' . $exp->id, 'align' => 'center', 'className' => 'fw-bold'],
            ['text' => $exp->expense_date ? \Illuminate\Support\Carbon::parse($exp->expense_date)->format('d M Y') : '—', 'align' => 'center'],
            ['text' => $itemsSummary ?: '—', 'align' => 'left'],
            ['text' => $routeNote ?: '—', 'align' => 'left'],
            ['text' => ucfirst($exp->status ?? '—'), 'align' => 'center'],
            ['text' => '৳ ' . number_format((float) $exp->total_amount, 2), 'align' => 'right', 'className' => 'fw-bold'],
        ];
    })->all();

    $printFundRows = $fundDistributions->values()->map(function ($fd) {
        return [
            ['text' => '#' . $fd->id, 'align' => 'center', 'className' => 'fw-bold'],
            ['text' => ($fd->received_at ?? $fd->created_at)?->format('d M Y') ?? '—', 'align' => 'center'],
            ['text' => $fd->resolvedSourceDisplay() ?: 'Direct / Admin', 'align' => 'left'],
            ['text' => $fd->note ?: '—', 'align' => 'left'],
            ['text' => '৳ ' . number_format((float) $fd->amount, 2), 'align' => 'right'],
            ['text' => '৳ ' . number_format($fd->effectiveReceivedAmount(), 2), 'align' => 'right', 'className' => 'fw-bold'],
        ];
    })->all();

    $expPrintByTab = [
        '#tabExpCategories' => [
            'title' => $expBaseTitle . ' — Category Breakdown',
            'subtitle' => $expBaseSub,
            'orientation' => 'landscape',
            'columns' => ['#', 'Expense Category', 'Items', 'Posted Amount', 'Draft Amount', 'Total Amount', 'Share'],
            'rows' => $printCatRows,
            'footerRows' => [[
                ['text' => 'Total:', 'colspan' => 2, 'align' => 'right'],
                ['text' => (int) $categoryBreakdown->sum('item_count'), 'align' => 'center'],
                ['text' => '৳ ' . number_format((float) $categoryBreakdown->sum('posted_amount'), 2), 'align' => 'right'],
                ['text' => '৳ ' . number_format((float) $categoryBreakdown->sum('draft_amount'), 2), 'align' => 'right'],
                ['text' => '৳ ' . number_format((float) $categoryBreakdown->sum('total_amount'), 2), 'align' => 'right'],
                ['text' => '100%', 'align' => 'center'],
            ]],
        ],
        '#tabExpEntries' => [
            'title' => $expBaseTitle . ' — Expense Entries',
            'subtitle' => $expBaseSub,
            'orientation' => 'landscape',
            'columns' => ['Exp #', 'Date', 'Items Breakdown', 'Route / Note', 'Status', 'Total Amount'],
            'rows' => $printExpRows,
            'footerRows' => [[
                ['text' => 'Total (' . $expenses->count() . ' Entries):', 'colspan' => 5, 'align' => 'right'],
                ['text' => '৳ ' . number_format((float) $expenses->sum('total_amount'), 2), 'align' => 'right'],
            ]],
        ],
        '#tabExpFunds' => [
            'title' => $expBaseTitle . ' — Fund Received',
            'subtitle' => $expBaseSub,
            'orientation' => 'landscape',
            'columns' => ['Dist #', 'Received At', 'Collection Source', 'Note', 'Assigned', 'Received'],
            'rows' => $printFundRows,
            'footerRows' => [[
                ['text' => 'Total Received in Period:', 'colspan' => 5, 'align' => 'right'],
                ['text' => '৳ ' . number_format((float) $totals['fund_received'], 2), 'align' => 'right'],
            ]],
        ],
    ];
@endphp

<script>
    (function() {
        const expPrintByTab = @json($expPrintByTab);
        $('#btnPrintExpenseDetails').off('click').on('click', function() {
            if (!window.ReportPrint) return;
            const activeTarget = $('#expenseDetailTabs .nav-link.active').attr('data-bs-target') || '#tabExpCategories';
            const payload = expPrintByTab[activeTarget] || expPrintByTab['#tabExpCategories'];
            window.ReportPrint.print(payload);
        });
    })();
</script>
