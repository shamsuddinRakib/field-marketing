<style>
    .sale-modal-table td,
    .sale-modal-table th {
        vertical-align: middle !important;
        padding: 9px 12px !important;
    }

    .sale-modal-table .badge {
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
            <span>Date: <strong>{{ $filters['period_label'] ?? 'All Time' }}</strong></span>
            <span>Customer Filter: <strong>{{ ucfirst($filters['type'] ?? 'all') }}</strong></span>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<div class="modal-body p-24">
    {{-- 4 Core KPI Summary Cards --}}
    <div class="row g-2 mb-20">
        <div class="col-md col-6">
            <div class="p-12 radius-8 border bg-light text-center h-100">
                <div class="text-xs text-secondary-light mb-1">Total Spot Sale</div>
                <div class="fs-5 fw-bold text-primary-main">৳ {{ number_format($totals['total_spot_sale'], 2) }}</div>
                <div class="text-xs text-muted">{{ $totals['sales_count'] }} sales</div>
            </div>
        </div>
        <div class="col-md col-6">
            <div class="p-12 radius-8 border bg-light text-center h-100">
                <div class="text-xs text-secondary-light mb-1">Transfer to Admin</div>
                <div class="fs-5 fw-bold text-success-main">৳ {{ number_format($totals['sale_amt_transfer'], 2) }}</div>
                <div class="text-xs text-muted">Transferred cash</div>
            </div>
        </div>
        <div class="col-md col-6">
            <div class="p-12 radius-8 border bg-light text-center h-100">
                <div class="text-xs text-secondary-light mb-1">Spot Cash (Hand)</div>
                <div class="fs-5 fw-bold text-warning-main">৳ {{ number_format($totals['current_spot_sale_amount'], 2) }}</div>
                <div class="text-xs text-muted">Remaining in hand</div>
            </div>
        </div>
        <div class="col-md col-6">
            <div class="p-12 radius-8 border bg-light text-center h-100">
                <div class="text-xs text-secondary-light mb-1">Books Sold</div>
                <div class="fs-5 fw-bold text-info-main">{{ number_format($totals['total_books_sold']) }} copies</div>
                <div class="text-xs text-muted">Across {{ $productBreakdown->count() }} titles</div>
            </div>
        </div>
    </div>

    {{-- Tabs: Product Breakdown / Spot Sales List / Customer Breakdown --}}
    <ul class="nav nav-tabs mb-16" id="saleDetailTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active fw-medium text-sm" id="products-tab" data-bs-toggle="tab" data-bs-target="#tabProducts" type="button" role="tab">
                <iconify-icon icon="solar:book-bookmark-outline" class="me-1"></iconify-icon>
                Products Sold ({{ $productBreakdown->count() }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-medium text-sm" id="sales-tab" data-bs-toggle="tab" data-bs-target="#tabSales" type="button" role="tab">
                <iconify-icon icon="solar:cart-check-outline" class="me-1"></iconify-icon>
                Sales Transactions ({{ $sales->count() }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-medium text-sm" id="customers-tab" data-bs-toggle="tab" data-bs-target="#tabCustomers" type="button" role="tab">
                <iconify-icon icon="solar:users-group-two-rounded-outline" class="me-1"></iconify-icon>
                Customer Breakdown
            </button>
        </li>
    </ul>

    <div class="tab-content" id="saleDetailTabContent">
        {{-- TAB 1: PRODUCT BREAKDOWN --}}
        <div class="tab-pane fade show active" id="tabProducts" role="tabpanel">
            @if ($productBreakdown->isEmpty())
                <div class="alert alert-light border text-center py-4 mb-0">
                    No products sold by this representative during the selected period.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0 sale-modal-table">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;" class="text-center">#</th>
                                <th>Product / Book Title</th>
                                <th class="text-center" style="width: 140px;">Quantity Sold</th>
                                <th class="text-end" style="width: 140px;">Unit Price (Avg)</th>
                                <th class="text-end" style="width: 160px;">Total Sale Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($productBreakdown as $idx => $p)
                                <tr>
                                    <td class="text-center text-muted">{{ $idx + 1 }}</td>
                                    <td>
                                        <strong>{{ $p->product_name }}</strong>
                                        <div class="text-xs text-muted">ID #{{ $p->product_id }}</div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-info-50 text-info-600 px-10 py-4 radius-4 fw-semibold">
                                            {{ number_format((int) $p->total_quantity) }} copies
                                        </span>
                                    </td>
                                    <td class="text-end">৳ {{ number_format((float) $p->avg_price, 2) }}</td>
                                    <td class="text-end fw-bold text-primary-main">৳ {{ number_format((float) $p->total_amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="2" class="text-end">Total:</td>
                                <td class="text-center">{{ number_format($totals['total_books_sold']) }} copies</td>
                                <td></td>
                                <td class="text-end text-primary-main">৳ {{ number_format((float) $productBreakdown->sum('total_amount'), 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>

        {{-- TAB 2: SPOT SALES TRANSACTIONS LIST --}}
        <div class="tab-pane fade" id="tabSales" role="tabpanel">
            @if ($sales->isEmpty())
                <div class="alert alert-light border text-center py-4 mb-0">
                    No spot sales recorded for this representative during the selected period.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0 sale-modal-table">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 80px;">Sale #</th>
                                <th style="width: 130px;">Date &amp; Time</th>
                                <th style="width: 100px;">Type</th>
                                <th>Customer Details</th>
                                <th>Products Sold</th>
                                <th class="text-end" style="width: 110px;">Subtotal</th>
                                <th class="text-end" style="width: 100px;">Discount</th>
                                <th class="text-end" style="width: 120px;">Net Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sales as $sale)
                                @php
                                    $cType = $sale->customerType();
                                    $typeBadge = match ($cType) {
                                        'teacher' => '<span class="badge bg-primary-50 text-primary-600">Teacher</span>',
                                        'library' => '<span class="badge bg-info-50 text-info-600">Library</span>',
                                        'student' => '<span class="badge bg-success-50 text-success-600">Student</span>',
                                        default   => '<span class="badge bg-secondary-50 text-secondary-600">—</span>',
                                    };
                                    $instName = $sale->customer?->institution?->institution_name ?? $sale->student?->institution?->institution_name;
                                @endphp
                                <tr>
                                    <td><strong>#{{ $sale->id }}</strong></td>
                                    <td>
                                        <div class="text-xs">{{ $sale->created_at?->format('d M Y') }}</div>
                                        <div class="text-xs text-muted">{{ $sale->created_at?->format('h:i A') }}</div>
                                    </td>
                                    <td>{!! $typeBadge !!}</td>
                                    <td>
                                        <strong>{{ $sale->customerName() }}</strong>
                                        @if ($sale->customerPhone() && $sale->customerPhone() !== '—')
                                            <div class="text-xs text-muted"><i class="ri-phone-line"></i> {{ $sale->customerPhone() }}</div>
                                        @endif
                                        @if ($instName)
                                            <div class="text-xs text-primary-light"><i class="ri-building-line"></i> {{ $instName }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @foreach ($sale->items as $it)
                                            <div class="text-xs">
                                                • {{ $it->product?->name ?? 'Product #' . $it->product_id }}
                                                <span class="text-muted">({{ $it->quantity }} × ৳{{ number_format((float) $it->price, 2) }})</span>
                                            </div>
                                        @endforeach
                                    </td>
                                    <td class="text-end text-muted">৳ {{ number_format((float) $sale->subtotal, 2) }}</td>
                                    <td class="text-end text-danger">
                                        {{ (float) $sale->discount > 0 ? '-৳ ' . number_format((float) $sale->discount, 2) : '—' }}
                                    </td>
                                    <td class="text-end fw-bold text-primary-main">৳ {{ number_format((float) $sale->total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="5" class="text-end">Total ({{ $sales->count() }} Sales):</td>
                                <td class="text-end">৳ {{ number_format((float) $sales->sum('subtotal'), 2) }}</td>
                                <td class="text-end text-danger">-৳ {{ number_format((float) $sales->sum('discount'), 2) }}</td>
                                <td class="text-end text-primary-main">৳ {{ number_format((float) $sales->sum('total'), 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>

        {{-- TAB 3: CUSTOMER BREAKDOWN --}}
        <div class="tab-pane fade" id="tabCustomers" role="tabpanel">
            <div class="row g-3 mb-16">
                <div class="col-md-4">
                    <div class="p-16 radius-8 border bg-light text-center h-100">
                        <div class="text-xs text-secondary-light mb-1">Teacher Sales</div>
                        <h5 class="fw-bold text-primary-main mb-1">৳ {{ number_format($totals['teacher_amount'], 2) }}</h5>
                        <div class="text-xs text-muted">{{ $totals['teacher_count'] }} transactions</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-16 radius-8 border bg-light text-center h-100">
                        <div class="text-xs text-secondary-light mb-1">Library Sales</div>
                        <h5 class="fw-bold text-info-main mb-1">৳ {{ number_format($totals['library_amount'], 2) }}</h5>
                        <div class="text-xs text-muted">{{ $totals['library_count'] }} transactions</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-16 radius-8 border bg-light text-center h-100">
                        <div class="text-xs text-secondary-light mb-1">Student Sales</div>
                        <h5 class="fw-bold text-success-main mb-1">৳ {{ number_format($totals['student_amount'], 2) }}</h5>
                        <div class="text-xs text-muted">{{ $totals['student_count'] }} transactions</div>
                    </div>
                </div>
            </div>

            <div class="p-16 radius-8 border bg-white">
                <h6 class="text-sm fw-semibold mb-12">Customer Summary Summary</h6>
                <div class="text-xs text-secondary-light">
                    • <strong>Teachers:</strong> {{ $totals['teacher_count'] }} sales totaling ৳ {{ number_format($totals['teacher_amount'], 2) }}<br>
                    • <strong>Libraries:</strong> {{ $totals['library_count'] }} sales totaling ৳ {{ number_format($totals['library_amount'], 2) }}<br>
                    • <strong>Students:</strong> {{ $totals['student_count'] }} sales totaling ৳ {{ number_format($totals['student_amount'], 2) }}
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-20">
        <button type="button" id="btnPrintSaleDetails"
            class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
            <i class="ri-printer-line text-lg"></i>
            Print Details
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
    </div>
</div>

@php
    $printProducts = $productBreakdown->values()->map(function ($p, $idx) {
        return [
            ['text' => $idx + 1, 'align' => 'center'],
            ['text' => $p->product_name . ' (ID #' . $p->product_id . ')', 'align' => 'left', 'className' => 'fw-bold'],
            ['text' => number_format((int) $p->total_quantity) . ' copies', 'align' => 'center'],
            ['text' => '৳ ' . number_format((float) $p->avg_price, 2), 'align' => 'right'],
            ['text' => '৳ ' . number_format((float) $p->total_amount, 2), 'align' => 'right', 'className' => 'fw-bold'],
        ];
    })->all();

    $printSales = $sales->values()->map(function ($sale) {
        $itemsText = $sale->items->map(function ($it) {
            return ($it->product?->name ?? 'Product #' . $it->product_id) . ' (' . $it->quantity . ' × ৳' . number_format((float) $it->price, 2) . ')';
        })->implode(', ');
        $cust = $sale->customerName();
        if ($sale->customerPhone() && $sale->customerPhone() !== '—') {
            $cust .= ' (' . $sale->customerPhone() . ')';
        }
        return [
            ['text' => '#' . $sale->id, 'align' => 'center', 'className' => 'fw-bold'],
            ['text' => $sale->created_at?->format('d M Y h:i A') ?? '—', 'align' => 'center'],
            ['text' => ucfirst($sale->customerType() ?: '—'), 'align' => 'center'],
            ['text' => $cust, 'align' => 'left'],
            ['text' => $itemsText ?: '—', 'align' => 'left'],
            ['text' => '৳ ' . number_format((float) $sale->subtotal, 2), 'align' => 'right'],
            ['text' => (float) $sale->discount > 0 ? '-৳ ' . number_format((float) $sale->discount, 2) : '—', 'align' => 'right'],
            ['text' => '৳ ' . number_format((float) $sale->total, 2), 'align' => 'right', 'className' => 'fw-bold'],
        ];
    })->all();

    $printCustomers = [
        [
            ['text' => 'Teachers', 'align' => 'left', 'className' => 'fw-bold'],
            ['text' => (int) $totals['teacher_count'], 'align' => 'center'],
            ['text' => '৳ ' . number_format((float) $totals['teacher_amount'], 2), 'align' => 'right', 'className' => 'fw-bold'],
        ],
        [
            ['text' => 'Libraries', 'align' => 'left', 'className' => 'fw-bold'],
            ['text' => (int) $totals['library_count'], 'align' => 'center'],
            ['text' => '৳ ' . number_format((float) $totals['library_amount'], 2), 'align' => 'right', 'className' => 'fw-bold'],
        ],
        [
            ['text' => 'Students', 'align' => 'left', 'className' => 'fw-bold'],
            ['text' => (int) $totals['student_count'], 'align' => 'center'],
            ['text' => '৳ ' . number_format((float) $totals['student_amount'], 2), 'align' => 'right', 'className' => 'fw-bold'],
        ],
    ];

    $baseTitle = 'Sale Amount Details — ' . $user->name . (!empty($mr->employee_id) ? ' (' . $mr->employee_id . ')' : '');
    $baseSubtitle = 'Period: ' . ($filters['period_label'] ?? 'All Time') . ' | Customer Filter: ' . ucfirst($filters['type'] ?? 'all');

    $printByTab = [
        '#tabProducts' => [
            'title' => $baseTitle . ' — Products Sold',
            'subtitle' => $baseSubtitle,
            'orientation' => 'portrait',
            'columns' => ['#', 'Product / Book Title', 'Quantity Sold', 'Unit Price (Avg)', 'Total Sale Amount'],
            'rows' => $printProducts,
            'footerRows' => [[
                ['text' => 'Total:', 'colspan' => 2, 'align' => 'right'],
                ['text' => number_format($totals['total_books_sold']) . ' copies', 'align' => 'center'],
                ['text' => ''],
                ['text' => '৳ ' . number_format((float) $productBreakdown->sum('total_amount'), 2), 'align' => 'right'],
            ]],
        ],
        '#tabSales' => [
            'title' => $baseTitle . ' — Sales Transactions',
            'subtitle' => $baseSubtitle,
            'orientation' => 'landscape',
            'columns' => ['Sale #', 'Date & Time', 'Type', 'Customer Details', 'Products Sold', 'Subtotal', 'Discount', 'Net Total'],
            'rows' => $printSales,
            'footerRows' => [[
                ['text' => 'Total (' . $sales->count() . ' Sales):', 'colspan' => 5, 'align' => 'right'],
                ['text' => '৳ ' . number_format((float) $sales->sum('subtotal'), 2), 'align' => 'right'],
                ['text' => '-৳ ' . number_format((float) $sales->sum('discount'), 2), 'align' => 'right'],
                ['text' => '৳ ' . number_format((float) $sales->sum('total'), 2), 'align' => 'right'],
            ]],
        ],
        '#tabCustomers' => [
            'title' => $baseTitle . ' — Customer Breakdown',
            'subtitle' => $baseSubtitle,
            'orientation' => 'portrait',
            'columns' => ['Customer Type', 'Transactions', 'Total Amount'],
            'rows' => $printCustomers,
            'footerRows' => [[
                ['text' => 'Total:', 'align' => 'right'],
                ['text' => (int) ($totals['teacher_count'] + $totals['library_count'] + $totals['student_count']), 'align' => 'center'],
                ['text' => '৳ ' . number_format((float) ($totals['teacher_amount'] + $totals['library_amount'] + $totals['student_amount']), 2), 'align' => 'right'],
            ]],
        ],
    ];
@endphp

<script>
    (function() {
        const printByTab = @json($printByTab);
        $('#btnPrintSaleDetails').off('click').on('click', function() {
            if (!window.ReportPrint) return;
            const activeTarget = $('#saleDetailTabs .nav-link.active').attr('data-bs-target') || '#tabProducts';
            const payload = printByTab[activeTarget] || printByTab['#tabProducts'];
            window.ReportPrint.print(payload);
        });
    })();
</script>
