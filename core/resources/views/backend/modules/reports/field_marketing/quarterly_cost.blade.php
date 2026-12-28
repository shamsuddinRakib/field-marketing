@extends('backend.layouts.master')

@section('meta')
    <title>Quarterly Cost - Field Marketing | {{ config('app.name', 'Field Marketing') }}</title>
    
    <style>
        #quarterlyCostForm .select2-container {
            width: 100% !important;
        }

        #quarterlyCostForm .select2-container--default .select2-selection--single {
            height: 40px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            display: flex;
            align-items: center;
        }

        #quarterlyCostForm .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px;
            padding-left: 12px;
            padding-right: 30px;
        }

        #quarterlyCostForm .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 38px;
        }

        #quarterlyCostForm .select2-container--default .select2-selection--single .select2-selection__clear {
            position: relative;
            z-index: 2;
            margin-right: 4px;
        }

        .qc-sheet-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            background: #e9ecf1;
        }

        .qc-sheet-table th,
        .qc-sheet-table td {
            padding: 8px 12px;
            border: 1px solid #d6dbe4;
        }

        .qc-sheet-month-hdr {
            background: #b84b39 !important;
            color: #ffffff !important;
            font-weight: 700;
            text-align: center;
            letter-spacing: 0.5px;
        }

        .qc-sheet-subhdr th {
            background: #dce1ea;
            color: #1f2937;
            font-weight: 700;
            font-size: 12px;
        }

        .qc-sheet-total-row td {
            background: #b84b39 !important;
            color: #ffffff !important;
            font-weight: 700;
        }

        .qc-subtotal-cell {
            font-weight: 700;
            color: #111827;
            text-align: right;
        }

        .qc-month-sep {
            border-right: 3px solid #ffffff !important;
        }
    </style>
@endsection


@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24 d-print-none">
        <div>
            <h6 class="fw-semibold mb-1">Quarterly Cost</h6>
            <p class="text-sm text-secondary-light mb-0">
                3-month Quarter cost sheet: Monthly Salary, Expense Categories &amp; Specimen Copy value (Product Price).
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('report.field-marketing.index') }}"
                class="btn btn-outline-secondary btn-sm px-12 py-8 radius-8 d-inline-flex align-items-center gap-1">
                <iconify-icon icon="solar:arrow-left-outline" class="text-lg"></iconify-icon>
                Back to Reports
            </a>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="card mb-24 d-print-none">
        <div class="card-body">
            <form id="quarterlyCostForm" action="{{ route('report.field-marketing.quarterly-cost.ajax') }}" method="POST"
                onsubmit="return false;">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label for="qcPeriod" class="form-label fw-medium mb-1">Quarter / Period</label>
                        <select id="qcPeriod" name="period" class="form-select">
                            <option value="current_quarter" selected>Current Quarter ({{ $currentYear }}
                                Q{{ $currentQuarter }})</option>
                            <option value="last_quarter">Last Quarter</option>
                            <option value="q1">Q1 (Jan – Mar)</option>
                            <option value="q2">Q2 (Apr – Jun)</option>
                            <option value="q3">Q3 (Jul – Sep)</option>
                            <option value="q4">Q4 (Oct – Dec)</option>
                            <option value="all_quarters">Full Year (All Quarters)</option>
                            <option value="custom">Custom Date Range</option>
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-2 col-md-6 d-none" id="qcYearWrap">
                        <label for="qcYear" class="form-label fw-medium mb-1">Year</label>
                        <select id="qcYear" name="year" class="form-select">
                            @foreach ($years as $yr)
                                <option value="{{ $yr }}" {{ $yr === $currentYear ? 'selected' : '' }}>
                                    {{ $yr }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-none qc-custom-wrap">
                        <label for="qcStartDate" class="form-label fw-medium mb-1">Start Date</label>
                        <input type="date" id="qcStartDate" name="start_date" class="form-control"
                            value="{{ now()->firstOfQuarter()->toDateString() }}">
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-none qc-custom-wrap">
                        <label for="qcEndDate" class="form-label fw-medium mb-1">End Date</label>
                        <input type="date" id="qcEndDate" name="end_date" class="form-control"
                            value="{{ now()->lastOfQuarter()->toDateString() }}">
                    </div>

                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label for="qcUserFilter" class="form-label fw-medium mb-1">Representative</label>
                        <select id="qcUserFilter" name="user_id" class="form-select js-s2-ajax"
                            data-url="{{ route('marketing-representative.marketing-representatives.select2') }}"
                            data-placeholder="All Representatives" data-allow-clear="true">
                            <option value="">All Representatives</option>
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6">
                        <label for="qcSalary" class="form-label fw-medium mb-1">Monthly Salary (BDT)</label>
                        <input type="number" id="qcSalary" name="salary" class="form-control" min="0"
                            step="0.01" value="0" placeholder="Enter monthly salary">
                    </div>

                    <div class="col-xl-auto col-md-12 d-flex gap-2">
                        <button type="submit" id="btnApplyQc"
                            class="btn btn-primary px-16 py-9 d-inline-flex align-items-center gap-1">
                            <iconify-icon icon="solar:filter-outline" class="text-lg"></iconify-icon>
                            Apply
                        </button>
                        <button type="button" id="btnResetQc" class="btn btn-outline-secondary px-14 py-9">
                            Reset
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Summary KPI Cards --}}
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-3 mb-24 d-print-none">
        <div class="col">
            <div class="card shadow-none border bg-gradient-start-1 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1" id="kpiQcSalaryTitle">Total Salary (3 Months)</p>
                            <h5 class="mb-0 fw-bold" id="kpiQcSalary">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-cyan rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:user-check-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0" id="kpiQcSalarySub">
                        Fixed monthly salary × 3 months
                    </p>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card shadow-none border bg-gradient-start-2 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Total Expenses</p>
                            <h5 class="mb-0 fw-bold" id="kpiQcExpense">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-purple rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:bill-list-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Posted T.A, D.A, H.Rent, M.A, Others (H.A), TOB
                    </p>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card shadow-none border bg-gradient-start-3 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Specimen Copy Cost</p>
                            <h5 class="mb-0 fw-bold" id="kpiQcSpecimen">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-warning-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:book-2-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Received specimen book request qty × product price
                    </p>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card shadow-none border bg-gradient-start-5 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Total Book Request</p>
                            <h5 class="mb-0 fw-bold">
                                <span id="kpiQcBookReqTotal">0</span>
                                <span class="text-xs fw-normal text-muted">(<span id="kpiQcBookReqQty">0</span>
                                    qty)</span>
                            </h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-primary-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:documents-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-1 mt-10 text-xs" id="kpiQcBookReqBadges">
                        <span class="badge bg-warning-focus text-warning-main">Pending: 0 (0)</span>
                        <span class="badge bg-info-focus text-info-main">Approved: 0 (0)</span>
                        <span class="badge bg-success-100 text-success-600">Received: 0 (0)</span>
                        <span class="badge bg-danger-focus text-danger-main">Rejected: 0 (0)</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card shadow-none border bg-gradient-start-4 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Quarter Grand Total</p>
                            <h5 class="mb-0 fw-bold text-danger-main" id="kpiQcGrand">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-danger-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:wallet-money-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Salary + Expenses + Specimen Copy
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Cost Sheet Card --}}
    <div class="card radius-12">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 d-print-none">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h6 class="mb-0 fw-semibold">Quarterly Cost Sheet</h6>
                <span class="badge bg-primary-50 text-primary-600 px-12 py-6 radius-6" id="qcPeriodBadge">—</span>
            </div>
            <div class="d-flex align-items-center gap-2 d-print-none flex-wrap">
                <button type="button" id="btnExportQcCsv"
                    class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="mdi:file-excel-outline" class="text-lg"></iconify-icon>
                    Export CSV
                </button>
                <button type="button" id="btnPrintQc"
                    class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="solar:printer-outline" class="text-lg"></iconify-icon>
                    Print
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="text-center mb-16">
                <h5 class="fw-bold mb-1" style="color: #b84b39;">QUARTERLY COST</h5>
                <div class="fw-semibold text-dark" id="qcSheetQuarterLabel">QUARTER</div>
                <div class="text-xs text-muted mt-1" id="qcSheetRepLabel"></div>
            </div>
            <div class="table-responsive" id="qcSheetWrap">
                <div class="text-center text-muted py-24">Loading...</div>
            </div>
        </div>
    </div>
@endsection

@section('style')
    <style>
        @media print {
            @page {
                size: landscape;
                margin: 10mm;
            }

            .d-print-none,
            .no-print,
            .sidebar,
            .navbar-header,
            .d-footer {
                display: none !important;
            }

            .dashboard-main {
                margin-left: 0 !important;
                padding: 0 !important;
            }

            .card {
                border: none !important;
                box-shadow: none !important;
            }

            .qc-sheet-table,
            .qc-sheet-month-hdr,
            .qc-sheet-total-row td {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
@endsection


@section('script')
    <script>
        (function() {
            window.S2 && window.S2.auto && window.S2.auto();
            if ($.fn.select2) {
                $('#qcPeriod').select2({
                    width: '100%'
                });
            }

            const $form = $('#quarterlyCostForm');
            let currentData = null;

            function syncPeriodVisibility() {
                const p = $('#qcPeriod').val();
                const showYear = ['q1', 'q2', 'q3', 'q4', 'all_quarters'].includes(p);
                const showCustom = p === 'custom';
                $('#qcYearWrap').toggleClass('d-none', !showYear);
                $('.qc-custom-wrap').toggleClass('d-none', !showCustom);
            }

            function fmt(v) {
                return Number(v || 0).toLocaleString(undefined, {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 2
                });
            }

            function esc(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function renderCostSheet(res) {
                const months = res.months || [];
                if (!months.length) {
                    $('#qcSheetWrap').html('<div class="text-center text-muted py-24">No data available.</div>');
                    return;
                }

                const expenseRows = [{
                        key: 'ta',
                        label: 'T.A'
                    },
                    {
                        key: 'da',
                        label: 'D.A'
                    },
                    {
                        key: 'house_rent',
                        label: 'HOUSE RENT'
                    },
                    {
                        key: 'ma',
                        label: 'M.A'
                    },
                    {
                        key: 'others',
                        label: 'OTHERS (incl. H.A)'
                    },
                    {
                        key: 'tob',
                        label: 'TOB'
                    },
                ];

                let theadMonths = '';
                let theadCols = '';
                months.forEach((m, idx) => {
                    const sep = idx < months.length - 1 ? ' qc-month-sep' : '';
                    theadMonths += `<th colspan="3" class="qc-sheet-month-hdr${sep}">${esc(m.month_name)}</th>`;
                    theadCols += `
                        <th>PARTICULAR'S</th>
                        <th class="text-end">AMOUNT</th>
                        <th class="text-end${sep}">TOTAL</th>
                    `;
                });

                let tbody = '';

                // Salary row + Salary subtotal row
                tbody += '<tr>';
                months.forEach((m, idx) => {
                    const sep = idx < months.length - 1 ? ' qc-month-sep' : '';
                    tbody += `
                        <td class="fw-medium">SALARY</td>
                        <td class="text-end">${fmt(m.salary)}</td>
                        <td class="text-end${sep}"></td>
                    `;
                });
                tbody += '</tr><tr>';
                months.forEach((m, idx) => {
                    const sep = idx < months.length - 1 ? ' qc-month-sep' : '';
                    tbody += `
                        <td></td>
                        <td></td>
                        <td class="qc-subtotal-cell${sep}">${fmt(m.salary)}</td>
                    `;
                });
                tbody += '</tr>';

                // Expense category rows
                expenseRows.forEach(er => {
                    tbody += '<tr>';
                    months.forEach((m, idx) => {
                        const sep = idx < months.length - 1 ? ' qc-month-sep' : '';
                        const val = (m.expenses && m.expenses[er.key]) ? m.expenses[er.key] : 0;
                        tbody += `
                            <td class="fw-medium">${esc(er.label)}</td>
                            <td class="text-end">${fmt(val)}</td>
                            <td class="text-end${sep}"></td>
                        `;
                    });
                    tbody += '</tr>';
                });

                // Expense subtotal row
                tbody += '<tr>';
                months.forEach((m, idx) => {
                    const sep = idx < months.length - 1 ? ' qc-month-sep' : '';
                    const sub = (m.expenses && m.expenses.subtotal) ? m.expenses.subtotal : 0;
                    tbody += `
                        <td></td>
                        <td></td>
                        <td class="qc-subtotal-cell${sep}">${fmt(sub)}</td>
                    `;
                });
                tbody += '</tr>';

                // Specimen Copy row + Specimen subtotal row
                tbody += '<tr>';
                months.forEach((m, idx) => {
                    const sep = idx < months.length - 1 ? ' qc-month-sep' : '';
                    tbody += `
                        <td class="fw-medium">SPECIMEN COPY</td>
                        <td class="text-end">${fmt(m.specimen_copy)}</td>
                        <td class="text-end${sep}"></td>
                    `;
                });
                tbody += '</tr><tr>';
                months.forEach((m, idx) => {
                    const sep = idx < months.length - 1 ? ' qc-month-sep' : '';
                    tbody += `
                        <td></td>
                        <td></td>
                        <td class="qc-subtotal-cell${sep}">${fmt(m.specimen_copy)}</td>
                    `;
                });
                tbody += '</tr>';

                // Bottom TOTAL row
                tbody += '<tr class="qc-sheet-total-row">';
                months.forEach((m, idx) => {
                    const sep = idx < months.length - 1 ? ' qc-month-sep' : '';
                    tbody += `
                        <td>TOTAL</td>
                        <td></td>
                        <td class="text-end${sep}">${fmt(m.grand_total)}</td>
                    `;
                });
                tbody += '</tr>';

                $('#qcSheetWrap').html(`
                    <table class="qc-sheet-table">
                        <thead>
                            <tr>${theadMonths}</tr>
                            <tr class="qc-sheet-subhdr">${theadCols}</tr>
                        </thead>
                        <tbody>${tbody}</tbody>
                    </table>
                `);
            }

            function loadQuarterlyCost() {
                $.ajax({
                    url: $form.attr('action'),
                    type: 'POST',
                    data: $form.serialize(),
                    success: function(res) {
                        currentData = res;
                        const label = res.quarter_label || 'QUARTER';
                        $('#qcPeriodBadge').text(label);
                        $('#qcSheetQuarterLabel').text(label);

                        const repText = $('#qcUserFilter').val() ?
                            $('#qcUserFilter option:selected').text() :
                            'All Representatives';
                        $('#qcSheetRepLabel').text(`Representative: ${repText}`);

                        const s = res.summary || {};
                        const mCount = (res.months || []).length || 3;
                        $('#kpiQcSalaryTitle').text(
                            `Total Salary (${mCount} ${mCount === 1 ? 'Month' : 'Months'})`);
                        $('#kpiQcSalarySub').text(
                            `Fixed monthly salary × ${mCount} ${mCount === 1 ? 'month' : 'months'}`);
                        $('#kpiQcSalary').text(fmt(s.salary_total) + ' BDT');
                        $('#kpiQcExpense').text(fmt(s.expense_total) + ' BDT');
                        $('#kpiQcSpecimen').text(fmt(s.specimen_total) + ' BDT');
                        $('#kpiQcBookReqTotal').text(fmt(s.specimen_requested_total) + ' BDT');
                        $('#kpiQcBookReqQty').text(fmt(s.specimen_requested_qty));
                        $('#kpiQcBookReqBadges').html(`
                            <span class="badge bg-warning-focus text-warning-main">Pending: ${fmt(s.specimen_pending_total)} (${fmt(s.specimen_pending_qty)})</span>
                            <span class="badge bg-info-focus text-info-main">Approved: ${fmt(s.specimen_approved_total)} (${fmt(s.specimen_approved_qty)})</span>
                            <span class="badge bg-success-100 text-success-600">Received: ${fmt(s.specimen_total)} (${fmt(s.specimen_received_qty)})</span>
                            <span class="badge bg-danger-focus text-danger-main">Rejected: ${fmt(s.specimen_rejected_total)} (${fmt(s.specimen_rejected_qty)})</span>
                        `);
                        $('#kpiQcGrand').text(fmt(s.grand_total) + ' BDT');

                        renderCostSheet(res);
                    },
                    error: function() {
                        $('#qcSheetWrap').html(
                            '<div class="text-center text-danger py-24">Failed to load quarterly cost report.</div>'
                        );
                    }
                });
            }

            $('#qcPeriod').on('change', function() {
                syncPeriodVisibility();
                loadQuarterlyCost();
            });
            $('#qcYear').on('change', loadQuarterlyCost);
            $('#qcUserFilter').on('change', loadQuarterlyCost);

            $form.on('submit', function(e) {
                e.preventDefault();
                loadQuarterlyCost();
            });

            $('#btnResetQc').on('click', function() {
                $('#qcPeriod').val('current_quarter').trigger('change.select2');
                $('#qcUserFilter').val(null).trigger('change.select2');
                $('#qcSalary').val('0');
                syncPeriodVisibility();
                loadQuarterlyCost();
            });

            function buildExportMatrix(res) {
                const months = res.months || [];
                const rows = [{
                        label: 'SALARY',
                        vals: months.map(m => ({
                            amt: m.salary,
                            tot: m.salary
                        })),
                        bold: true
                    },
                    {
                        label: 'T.A',
                        vals: months.map(m => ({
                            amt: m.expenses?.ta || 0,
                            tot: null
                        }))
                    },
                    {
                        label: 'D.A',
                        vals: months.map(m => ({
                            amt: m.expenses?.da || 0,
                            tot: null
                        }))
                    },
                    {
                        label: 'HOUSE RENT',
                        vals: months.map(m => ({
                            amt: m.expenses?.house_rent || 0,
                            tot: null
                        }))
                    },
                    {
                        label: 'M.A',
                        vals: months.map(m => ({
                            amt: m.expenses?.ma || 0,
                            tot: null
                        }))
                    },
                    {
                        label: 'OTHERS (incl. H.A)',
                        vals: months.map(m => ({
                            amt: m.expenses?.others || 0,
                            tot: null
                        }))
                    },
                    {
                        label: 'TOB',
                        vals: months.map(m => ({
                            amt: m.expenses?.tob || 0,
                            tot: m.expenses?.subtotal || 0
                        })),
                        boldTotal: true
                    },
                    {
                        label: 'SPECIMEN COPY',
                        vals: months.map(m => ({
                            amt: m.specimen_copy || 0,
                            tot: m.specimen_copy || 0
                        })),
                        bold: true
                    },
                ];
                return {
                    months,
                    rows
                };
            }

            $('#btnPrintQc').on('click', function() {
                if (!currentData || !currentData.months || !currentData.months.length) return;
                const {
                    months,
                    rows
                } = buildExportMatrix(currentData);
                const repText = $('#qcUserFilter').val() ?
                    $('#qcUserFilter option:selected').text() :
                    'All Representatives';

                const columns = ['PARTICULARS'];
                months.forEach(m => {
                    columns.push(`${m.month_name} (AMT)`);
                    columns.push(`${m.month_name} (TOTAL)`);
                });

                const rowsToPrint = rows.map(r => {
                    const cells = [{
                        text: r.label,
                        align: 'left',
                        className: r.bold ? 'fw-bold' : ''
                    }];
                    r.vals.forEach(v => {
                        cells.push({
                            text: fmt(v.amt),
                            align: 'right'
                        });
                        cells.push({
                            text: v.tot !== null ? fmt(v.tot) : '',
                            align: 'right',
                            className: (r.bold || r.boldTotal) && v.tot !== null ?
                                'fw-bold' : ''
                        });
                    });
                    return cells;
                });

                const summaryCells = [{
                    text: 'TOTAL',
                    align: 'left',
                    className: 'fw-bold'
                }];
                months.forEach(m => {
                    summaryCells.push({
                        text: '',
                        align: 'right'
                    });
                    summaryCells.push({
                        text: fmt(m.grand_total),
                        align: 'right',
                        className: 'fw-bold'
                    });
                });

                window.ReportPrint.print({
                    title: 'QUARTERLY COST',
                    subtitle: `${currentData.quarter_label} | Representative: ${repText}`,
                    orientation: 'landscape',
                    columns: columns,
                    rows: rowsToPrint,
                    footerRows: [summaryCells],
                    note: 'NOTE: Specimen Copy cost is calculated from received specimen book requests (qty × product price).'
                });
            });

            $('#btnExportQcCsv').on('click', function() {
                if (!currentData || !currentData.months || !currentData.months.length) return;
                const {
                    months,
                    rows
                } = buildExportMatrix(currentData);
                const repText = $('#qcUserFilter').val() ?
                    $('#qcUserFilter option:selected').text() :
                    'All Representatives';

                const headerCols = ['PARTICULARS'];
                months.forEach(m => {
                    headerCols.push(`${m.month_name} (AMOUNT)`);
                    headerCols.push(`${m.month_name} (TOTAL)`);
                });

                const lines = [
                    '"QUARTERLY COST"',
                    `"${currentData.quarter_label} | Representative: ${repText}"`,
                    '',
                    headerCols.join(',')
                ];

                rows.forEach(r => {
                    const rowArr = [`"${r.label}"`];
                    r.vals.forEach(v => {
                        rowArr.push(v.amt);
                        rowArr.push(v.tot !== null ? v.tot : '');
                    });
                    lines.push(rowArr.join(','));
                });

                const totalArr = ['"TOTAL"'];
                months.forEach(m => {
                    totalArr.push('');
                    totalArr.push(m.grand_total);
                });
                lines.push(totalArr.join(','));

                const blob = new Blob([lines.join('\n')], {
                    type: 'text/csv;charset=utf-8;'
                });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download =
                    `quarterly_cost_${String(currentData.quarter_label || 'report').toLowerCase().replace(/[^a-z0-9]+/g, '_')}.csv`;
                a.click();
                URL.revokeObjectURL(url);
            });

            syncPeriodVisibility();
            loadQuarterlyCost();
        })();
    </script>
@endsection
