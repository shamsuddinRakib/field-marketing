@extends('backend.layouts.master')

@section('meta')
    <title>Monthly Report - Field Marketing | {{ config('app.name', 'Field Marketing') }}</title>
    
    <style>
        #monthlyReportForm .select2-container {
            width: 100% !important;
        }

        #monthlyReportForm .select2-container--default .select2-selection--single {
            height: 40px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            display: flex;
            align-items: center;
        }

        #monthlyReportForm .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px;
            padding-left: 12px;
            padding-right: 30px;
        }

        #monthlyReportForm .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 38px;
        }

        #monthlyReportForm .select2-container--default .select2-selection--single .select2-selection__clear {
            position: relative;
            z-index: 2;
            margin-right: 4px;
        }
    </style>
@endsection


@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-1">Monthly Expense Report</h6>
            <p class="text-sm text-secondary-light mb-0">
                MR-wise monthly posted expense breakdown (D.A, H.R, Total D.A, T.A, M.A, TOB, O.Exp &amp; Total).
            </p>
        </div>
        <div class="d-flex align-items-center gap-2 d-print-none">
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
            <form id="monthlyReportForm" action="{{ route('report.field-marketing.monthly.ajax') }}" method="POST"
                onsubmit="return false;">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-xl-3 col-lg-3 col-md-4">
                        <label for="mrMonth" class="form-label fw-medium mb-1">Month</label>
                        <select id="mrMonth" name="month" class="form-select">
                            @for ($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" {{ $m === $currentMonth ? 'selected' : '' }}>
                                    {{ \Carbon\Carbon::createFromDate(2026, $m, 1)->format('F') }}
                                </option>
                            @endfor
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-2 col-md-4">
                        <label for="mrYear" class="form-label fw-medium mb-1">Year</label>
                        <select id="mrYear" name="year" class="form-select">
                            @foreach ($years as $yr)
                                <option value="{{ $yr }}" {{ $yr === $currentYear ? 'selected' : '' }}>
                                    {{ $yr }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <label for="mrUserFilter" class="form-label fw-medium mb-1">Representative</label>
                        <select id="mrUserFilter" name="user_id" class="form-select js-s2-ajax"
                            data-url="{{ route('marketing-representative.marketing-representatives.select2') }}"
                            data-placeholder="All Representatives" data-allow-clear="true">
                            <option value="">All Representatives</option>
                        </select>
                    </div>

                    <div class="col-xl-auto col-md-12 d-flex gap-2">
                        <button type="submit" id="btnApplyMonthly"
                            class="btn btn-primary px-16 py-9 d-inline-flex align-items-center gap-1">
                            <iconify-icon icon="solar:filter-outline" class="text-lg"></iconify-icon>
                            Apply
                        </button>
                        <button type="button" id="btnResetMonthly" class="btn btn-outline-secondary px-14 py-9">
                            Reset
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Summary KPI Cards --}}
    <div class="row g-3 mb-24 d-print-none">
        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-1 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Total D.A (D.A + H.R)</p>
                            <h5 class="mb-0 fw-bold" id="kpiTotalDa">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-cyan rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:home-2-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Daily Allowance + House Rent
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-2 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">T.A + M.A + TOB</p>
                            <h5 class="mb-0 fw-bold" id="kpiTaMaTob">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-purple rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:bus-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Transport, Mobile &amp; TOB Bills
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-3 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Other Expenses (O.Exp)</p>
                            <h5 class="mb-0 fw-bold" id="kpiOExp">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-warning-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:bill-list-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        All other expense categories
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-4 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Grand Total Expense</p>
                            <h5 class="mb-0 fw-bold text-success-main" id="kpiGrandTotal">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-success-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:wallet-money-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Total D.A + T.A + M.A + TOB + O.Exp
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Table Card --}}
    <div class="card radius-12">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h6 class="card-title mb-0 fw-semibold">MR Monthly Expense Summary</h6>
                <span class="badge bg-primary-50 text-primary-600 px-10 py-4 radius-6 text-xs"
                    id="monthlyPeriodBadge">Monthly Report</span>
            </div>

            <div class="d-flex align-items-center gap-2 d-print-none flex-wrap">
                <select id="monthlyPerPage" class="form-select form-select-sm" style="width: 90px;">
                    <option value="10" selected>10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="all">All</option>
                </select>
                <input type="text" id="monthlySearchInput" class="form-control form-control-sm" style="width: 210px;"
                    placeholder="Search MR or ID...">
                <button type="button" id="btnExportMonthlyCsv"
                    class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="mdi:file-excel-outline" class="text-lg"></iconify-icon>
                    Export CSV
                </button>
                <button type="button" id="btnPrintMonthly"
                    class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="solar:printer-outline" class="text-lg"></iconify-icon>
                    Print
                </button>
            </div>
        </div>

        <div class="card-body">
            {{-- Custom Printable Header (kept commented for separate download/print format)
            <div class="text-center mb-20">
                <h5 class="fw-bold mb-2">The Royal Scientific Publications</h5>
                <div class="fw-semibold text-dark">Field Marketing Department</div>
                <div class="text-secondary fw-medium" id="monthlyReportSubtitle">Monthly Report</div>
            </div> --}}

            <div class="table-responsive">
                <table class="table bordered-table mb-0 align-middle" id="monthlyReportTable">
                    <thead>
                        <tr>
                            <th style="width: 55px;" class="text-center">SL</th>
                            <th>Employee Name</th>
                            <th>Designation</th>
                            <th class="text-end">D.A</th>
                            <th class="text-end">H.R</th>
                            <th class="text-end">Total D.A</th>
                            <th class="text-end">T.A</th>
                            <th class="text-end">M.A</th>
                            <th class="text-end">TOB</th>
                            <th class="text-end">O.Exp</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody id="monthlyReportBody">
                        <tr>
                            <td colspan="11" class="text-center text-muted py-24">Loading...</td>
                        </tr>
                    </tbody>
                    <tfoot id="monthlyReportFoot" class="table-light fw-bold" style="display:none;">
                        <tr>
                            <td colspan="3" class="text-center">Total</td>
                            <td class="text-end" id="ftDa">0</td>
                            <td class="text-end" id="ftHr">0</td>
                            <td class="text-end" id="ftTotalDa">0</td>
                            <td class="text-end" id="ftTa">0</td>
                            <td class="text-end" id="ftMa">0</td>
                            <td class="text-end" id="ftTob">0</td>
                            <td class="text-end" id="ftOExp">0</td>
                            <td class="text-end" id="ftTotal">0</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-16 d-print-none"
                id="monthlyPaginationBar">
                <div class="text-xs text-muted" id="monthlyPageInfo"></div>
                <nav aria-label="Monthly report pagination">
                    <ul class="pagination pagination-sm mb-0 flex-wrap" id="monthlyPageButtons"></ul>
                </nav>
            </div>
        </div>
    </div>
@endsection

@section('style')
    <style>
        @media print {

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

            table th,
            table td {
                font-size: 11px !important;
                padding: 4px 6px !important;
            }
        }
    </style>
@endsection

@section('script')
    <script>
        (function() {
            window.S2 && window.S2.auto && window.S2.auto();

            const $form = $('#monthlyReportForm');
            const defaultMonth = '{{ $currentMonth }}';
            const defaultYear = '{{ $currentYear }}';
            let allRows = [];
            let filteredRows = [];
            let currentPage = 1;
            let currentTotals = {};
            let currentLabel = 'Monthly Report';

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

            function renderRows(rows) {
                if (!rows.length) {
                    $('#monthlyReportBody').html(
                        '<tr><td colspan="11" class="text-center text-muted py-24">No matching representatives found.</td></tr>'
                    );
                    $('#monthlyReportFoot').hide();
                    $('#monthlyPageInfo').text('');
                    $('#monthlyPageButtons').html('');
                    return;
                }

                const perPageVal = $('#monthlyPerPage').val() || '10';
                const perPage = perPageVal === 'all' ? Math.max(1, rows.length) : parseInt(perPageVal, 10);
                const totalPages = Math.max(1, Math.ceil(rows.length / perPage));
                if (currentPage > totalPages) currentPage = totalPages;

                const startIdx = (currentPage - 1) * perPage;
                const pageRows = rows.slice(startIdx, startIdx + perPage);

                const html = pageRows.map((r, idx) => {
                    const empBadge = r.employee_id ?
                        ` <span class="badge bg-neutral-100 text-dark ms-1">${esc(r.employee_id)}</span>` : '';
                    return `
                        <tr>
                            <td class="text-center">${startIdx + idx + 1}</td>
                            <td>
                                <span class="fw-semibold text-dark">${esc(r.mr_name)}</span>${empBadge}
                            </td>
                            <td class="text-secondary-light">${esc(r.designation)}</td>
                            <td class="text-end">${fmt(r.da)}</td>
                            <td class="text-end">${fmt(r.hr)}</td>
                            <td class="text-end fw-semibold text-primary">${fmt(r.total_da)}</td>
                            <td class="text-end">${fmt(r.ta)}</td>
                            <td class="text-end">${fmt(r.ma)}</td>
                            <td class="text-end">${fmt(r.tob)}</td>
                            <td class="text-end">${fmt(r.o_exp)}</td>
                            <td class="text-end fw-bold text-success-main">${fmt(r.total)}</td>
                        </tr>
                    `;
                }).join('');

                $('#monthlyReportBody').html(html);
                $('#ftDa').text(fmt(currentTotals.da));
                $('#ftHr').text(fmt(currentTotals.hr));
                $('#ftTotalDa').text(fmt(currentTotals.total_da));
                $('#ftTa').text(fmt(currentTotals.ta));
                $('#ftMa').text(fmt(currentTotals.ma));
                $('#ftTob').text(fmt(currentTotals.tob));
                $('#ftOExp').text(fmt(currentTotals.o_exp));
                $('#ftTotal').text(fmt(currentTotals.total));
                $('#monthlyReportFoot').show();

                $('#monthlyPageInfo').text(
                    `Showing ${startIdx + 1} to ${startIdx + pageRows.length} of ${rows.length} entries`
                );

                let pageItems = `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
                    <a class="page-link monthly-page-btn" href="javascript:void(0)" data-page="${currentPage - 1}">Previous</a>
                </li>`;
                for (let p = 1; p <= totalPages; p++) {
                    pageItems += `<li class="page-item ${p === currentPage ? 'active' : ''}">
                        <a class="page-link monthly-page-btn" href="javascript:void(0)" data-page="${p}">${p}</a>
                    </li>`;
                }
                pageItems += `<li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
                    <a class="page-link monthly-page-btn" href="javascript:void(0)" data-page="${currentPage + 1}">Next</a>
                </li>`;
                $('#monthlyPageButtons').html(pageItems);
            }

            function applySearch() {
                const q = ($('#monthlySearchInput').val() || '').trim().toLowerCase();
                filteredRows = !q ? allRows : allRows.filter(r =>
                    String(r.mr_name || '').toLowerCase().includes(q) ||
                    String(r.employee_id || '').toLowerCase().includes(q) ||
                    String(r.designation || '').toLowerCase().includes(q)
                );
                currentPage = 1;
                renderRows(filteredRows);
            }

            function loadMonthlyReport() {
                $.ajax({
                    url: $form.attr('action'),
                    type: 'POST',
                    data: $form.serialize(),
                    success: function(res) {
                        currentLabel = `Monthly Report ${res.month_label || ''}`.trim();
                        $('#monthlyPeriodBadge').text(res.month_label || 'Monthly Report');

                        allRows = res.rows || [];
                        currentTotals = res.totals || {};

                        const taMaTob = Number(currentTotals.ta || 0) + Number(currentTotals.ma || 0) +
                            Number(currentTotals.tob || 0);
                        $('#kpiTotalDa').text(fmt(currentTotals.total_da) + ' BDT');
                        $('#kpiTaMaTob').text(fmt(taMaTob) + ' BDT');
                        $('#kpiOExp').text(fmt(currentTotals.o_exp) + ' BDT');
                        $('#kpiGrandTotal').text(fmt(currentTotals.total) + ' BDT');

                        applySearch();
                    },
                    error: function() {
                        $('#monthlyReportBody').html(
                            '<tr><td colspan="11" class="text-center text-danger py-24">Failed to load monthly report.</td></tr>'
                        );
                        $('#monthlyReportFoot').hide();
                    }
                });
            }

            $form.on('submit', function(e) {
                e.preventDefault();
                loadMonthlyReport();
            });

            $('#mrMonth, #mrYear, #mrUserFilter').on('change', function() {
                loadMonthlyReport();
            });

            $('#btnResetMonthly').on('click', function() {
                $('#mrMonth').val(defaultMonth);
                $('#mrYear').val(defaultYear);
                $('#mrUserFilter').val(null).trigger('change.select2');
                $('#monthlySearchInput').val('');
                loadMonthlyReport();
            });

            $('#monthlySearchInput').on('input', applySearch);

            $('#monthlyPerPage').on('change', function() {
                currentPage = 1;
                renderRows(filteredRows);
            });

            $(document).on('click', '.monthly-page-btn', function() {
                const targetPage = parseInt($(this).data('page'), 10);
                if (!targetPage || targetPage < 1) return;
                currentPage = targetPage;
                renderRows(filteredRows);
            });

            $('#btnPrintMonthly').on('click', function() {
                const rowsToPrint = (filteredRows.length ? filteredRows : allRows).map((r, idx) => {
                    const name = r.employee_id ? `${r.mr_name} (${r.employee_id})` : r.mr_name;
                    return [{
                            text: idx + 1,
                            align: 'center'
                        },
                        {
                            text: name,
                            align: 'left',
                            className: 'fw-bold'
                        },
                        {
                            text: r.designation,
                            align: 'left'
                        },
                        {
                            text: fmt(r.da),
                            align: 'right'
                        },
                        {
                            text: fmt(r.hr),
                            align: 'right'
                        },
                        {
                            text: fmt(r.total_da),
                            align: 'right',
                            className: 'fw-bold'
                        },
                        {
                            text: fmt(r.ta),
                            align: 'right'
                        },
                        {
                            text: fmt(r.ma),
                            align: 'right'
                        },
                        {
                            text: fmt(r.tob),
                            align: 'right'
                        },
                        {
                            text: fmt(r.o_exp),
                            align: 'right'
                        },
                        {
                            text: fmt(r.total),
                            align: 'right',
                            className: 'fw-bold'
                        }
                    ];
                });

                window.ReportPrint.print({
                    title: currentLabel,
                    orientation: 'landscape',
                    columns: [
                        'SL', 'Employee Name', 'Designation',
                        'D.A', 'H.R', 'Total D.A', 'T.A', 'M.A', 'TOB', 'O.Exp', 'Total'
                    ],
                    rows: rowsToPrint,
                    footerRows: [
                        [{
                                text: 'Total',
                                colspan: 3,
                                align: 'center'
                            },
                            {
                                text: fmt(currentTotals.da),
                                align: 'right'
                            },
                            {
                                text: fmt(currentTotals.hr),
                                align: 'right'
                            },
                            {
                                text: fmt(currentTotals.total_da),
                                align: 'right'
                            },
                            {
                                text: fmt(currentTotals.ta),
                                align: 'right'
                            },
                            {
                                text: fmt(currentTotals.ma),
                                align: 'right'
                            },
                            {
                                text: fmt(currentTotals.tob),
                                align: 'right'
                            },
                            {
                                text: fmt(currentTotals.o_exp),
                                align: 'right'
                            },
                            {
                                text: fmt(currentTotals.total),
                                align: 'right'
                            }
                        ]
                    ]
                });
            });

            $('#btnExportMonthlyCsv').on('click', function() {
                if (!allRows.length) return;
                const lines = [
                    '"The Royal Scientific Publications"',
                    '"Field Marketing Department"',
                    `"${currentLabel}"`,
                    '',
                    ['SL', 'Employee Name', 'ID', 'Designation', 'D.A', 'H.R', 'Total D.A', 'T.A', 'M.A',
                        'TOB', 'O.Exp', 'Total'
                    ].join(',')
                ];
                allRows.forEach(r => {
                    lines.push([
                        r.sl,
                        `"${String(r.mr_name || '').replace(/"/g, '""')}"`,
                        `"${String(r.employee_id || '').replace(/"/g, '""')}"`,
                        `"${String(r.designation || '').replace(/"/g, '""')}"`,
                        r.da, r.hr, r.total_da, r.ta, r.ma, r.tob, r.o_exp, r.total
                    ].join(','));
                });
                lines.push([
                    '', 'Total', '', '',
                    currentTotals.da || 0,
                    currentTotals.hr || 0,
                    currentTotals.total_da || 0,
                    currentTotals.ta || 0,
                    currentTotals.ma || 0,
                    currentTotals.tob || 0,
                    currentTotals.o_exp || 0,
                    currentTotals.total || 0
                ].join(','));

                const blob = new Blob([lines.join('\n')], {
                    type: 'text/csv;charset=utf-8;'
                });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `${currentLabel.toLowerCase().replace(/\s+/g, '_')}.csv`;
                a.click();
                URL.revokeObjectURL(url);
            });

            loadMonthlyReport();
        })();
    </script>
@endsection
