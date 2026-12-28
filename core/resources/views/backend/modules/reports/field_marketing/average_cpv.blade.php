@extends('backend.layouts.master')

@section('meta')
    <title>Average Cost Per Visit - Field Marketing | {{ config('app.name', 'Field Marketing') }}</title>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-1">Average Cost Per Visit</h6>
            <p class="text-sm text-secondary-light mb-0">
                All MRs sorted Low to High by Min. CPV, with average calculated from the 1st 10 active MRs.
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
            <form id="avgCpvForm" action="{{ route('report.field-marketing.average-cpv.ajax') }}" method="POST"
                onsubmit="return false;">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label for="acPeriod" class="form-label fw-medium mb-1">Quarter / Period</label>
                        <select id="acPeriod" name="period" class="form-select">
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

                    <div class="col-xl-2 col-lg-2 col-md-6 d-none" id="acYearWrap">
                        <label for="acYear" class="form-label fw-medium mb-1">Year</label>
                        <select id="acYear" name="year" class="form-select">
                            @foreach ($years as $yr)
                                <option value="{{ $yr }}" @selected((int) $yr === (int) $currentYear)>{{ $yr }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-none ac-custom-wrap">
                        <label for="acStartDate" class="form-label fw-medium mb-1">Start Date</label>
                        <input type="date" id="acStartDate" name="start_date" class="form-control"
                            value="{{ now()->firstOfQuarter()->toDateString() }}">
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-none ac-custom-wrap">
                        <label for="acEndDate" class="form-label fw-medium mb-1">End Date</label>
                        <input type="date" id="acEndDate" name="end_date" class="form-control"
                            value="{{ now()->lastOfQuarter()->toDateString() }}">
                    </div>

                    <div class="col-xl-auto col-md-12 d-flex gap-2">
                        <button type="submit" id="btnApplyAc"
                            class="btn btn-primary px-16 py-9 d-inline-flex align-items-center gap-1">
                            <iconify-icon icon="solar:filter-outline" class="text-lg"></iconify-icon>
                            Apply
                        </button>
                        <button type="button" id="btnResetAc" class="btn btn-outline-secondary px-14 py-9">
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
                            <p class="fw-medium text-primary-light mb-1">1st 10 Average CPV</p>
                            <h5 class="mb-0 fw-bold text-danger-main" id="kpiAcFirst10Avg">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-cyan rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:chart-2-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Average of 1st 10 lowest CPV MRs
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-2 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Lowest CPV Officer</p>
                            <h6 class="mb-0 fw-bold text-dark" id="kpiAcLowestMr">—</h6>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-purple rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:cup-star-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Min. CPV: <span id="kpiAcLowestVal">0</span>
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-3 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Team Overall CPV</p>
                            <h5 class="mb-0 fw-bold" id="kpiAcTeamCpv">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-warning-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:wallet-money-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Total Expense ÷ Total Unique Institutions
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-4 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Total Representatives</p>
                            <h5 class="mb-0 fw-bold text-success-main" id="kpiAcTotalMrs">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-success-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:users-group-rounded-outline"
                                class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Sorted Low to High
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Table Card --}}
    <div class="card radius-12">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h6 class="card-title mb-0 fw-semibold">Cost Per Visit Ranking (Low to High)</h6>
                <span class="badge bg-danger-focus text-danger-main px-10 py-4 radius-6 text-xs fw-semibold"
                    id="acAvgBadge">AVERAGE COST PER VISIT: 0</span>
                <span class="badge bg-primary-50 text-primary-600 px-10 py-4 radius-6 text-xs" id="acPeriodBadge">Current
                    Quarter</span>
            </div>

            <div class="d-flex align-items-center gap-2 d-print-none flex-wrap">
                <select id="acPerPage" class="form-select form-select-sm" style="width: 90px;">
                    <option value="10">10</option>
                    <option value="25" selected>25</option>
                    <option value="50">50</option>
                    <option value="all">All</option>
                </select>
                <input type="text" id="acSearchInput" class="form-control form-control-sm" style="width: 200px;"
                    placeholder="Search MR or ID...">
                <button type="button" id="btnExportAcCsv"
                    class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="mdi:file-excel-outline" class="text-lg"></iconify-icon>
                    Export CSV
                </button>
                <button type="button" id="btnPrintAc"
                    class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="solar:printer-outline" class="text-lg"></iconify-icon>
                    Print
                </button>
            </div>
        </div>

        <div class="card-body">
            {{-- Custom Printable Header (kept commented for separate download/print format)
            <div class="text-center mb-20">
                <h5 class="fw-bold mb-2">AVERAGE COST PER VISIT</h5>
            </div>
            --}}

            <div class="table-responsive">
                <table class="table bordered-table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th style="width: 65px;" class="text-center">SL</th>
                            <th>MARKETING OFFICER'S NAME</th>
                            <th class="text-center">MIN. CPV</th>
                        </tr>
                    </thead>
                    <tbody id="acTableBody">
                        <tr>
                            <td colspan="3" class="text-center text-muted py-24">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-16 d-print-none"
                id="acPaginationBar">
                <div class="text-xs text-muted" id="acPageInfo"></div>
                <div class="d-flex gap-1" id="acPageButtons"></div>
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
        }
    </style>
@endsection

@section('script')
    <script>
        (function() {
            const $form = $('#avgCpvForm');
            let allRows = [];
            let filteredRows = [];
            let currentPage = 1;
            let currentPeriodLabel = 'Current Quarter';
            let currentFirst10Avg = 0;

            function fmt(v, decimals) {
                return Number(v || 0).toLocaleString(undefined, {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: decimals || 0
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

            function syncPeriodVisibility() {
                const p = $('#acPeriod').val();
                const showYear = ['q1', 'q2', 'q3', 'q4', 'all_quarters'].includes(p);
                const showCustom = p === 'custom';
                $('#acYearWrap').toggleClass('d-none', !showYear);
                $('.ac-custom-wrap').toggleClass('d-none', !showCustom);
            }

            function renderTable() {
                const perPageVal = $('#acPerPage').val();
                const perPage = perPageVal === 'all' ? Math.max(1, filteredRows.length) : parseInt(perPageVal, 10);
                const totalPages = Math.max(1, Math.ceil(filteredRows.length / perPage));
                if (currentPage > totalPages) currentPage = totalPages;

                const startIdx = (currentPage - 1) * perPage;
                const pageRows = filteredRows.slice(startIdx, startIdx + perPage);

                if (!pageRows.length) {
                    $('#acTableBody').html(
                        '<tr><td colspan="3" class="text-center text-muted py-24">No representatives found.</td></tr>'
                    );
                    $('#acPageInfo').text('');
                    $('#acPageButtons').html('');
                    return;
                }

                const html = pageRows.map(r => {
                    const emp = r.employee_id ? ` (${esc(r.employee_id)})` : '';
                    const topBadge = (r.sl <= 10 && r.cpv > 0) ?
                        ' <span class="badge bg-success-100 text-success-600 ms-1 text-xs">1st 10</span>' : '';
                    return `
                        <tr>
                            <td class="text-center fw-semibold">${String(r.sl).padStart(2, '0')}</td>
                            <td><span class="fw-semibold text-dark">${esc(r.mr_name)}${emp}</span>${topBadge}</td>
                            <td class="text-center fw-bold ${r.cpv > 0 ? 'text-primary' : 'text-muted'}">${fmt(r.cpv, 2)}</td>
                        </tr>
                    `;
                }).join('');
                $('#acTableBody').html(html);

                $('#acPageInfo').text(
                    `Showing ${startIdx + 1} to ${startIdx + pageRows.length} of ${filteredRows.length} entries`
                );

                let btns = '';
                for (let p = 1; p <= totalPages; p++) {
                    const cls = p === currentPage ? 'btn-primary' : 'btn-outline-secondary';
                    btns +=
                    `<button type="button" class="btn btn-sm ${cls} ac-page-btn" data-page="${p}">${p}</button>`;
                }
                $('#acPageButtons').html(btns);
            }

            function applySearch() {
                const q = ($('#acSearchInput').val() || '').trim().toLowerCase();
                filteredRows = !q ? allRows : allRows.filter(r =>
                    String(r.mr_name || '').toLowerCase().includes(q) ||
                    String(r.employee_id || '').toLowerCase().includes(q)
                );
                currentPage = 1;
                renderTable();
            }

            function loadAvgCpv() {
                $.ajax({
                    url: $form.attr('action'),
                    type: 'POST',
                    data: $form.serialize(),
                    success: function(res) {
                        currentPeriodLabel = res.period_label || 'Current Quarter';
                        currentFirst10Avg = res.first10_avg_cpv || 0;

                        $('#acPeriodBadge').text(currentPeriodLabel);
                        $('#acAvgBadge').text(`AVERAGE COST PER VISIT: ${fmt(currentFirst10Avg, 2)}`);

                        $('#kpiAcFirst10Avg').text(fmt(currentFirst10Avg, 2) + ' BDT');
                        $('#kpiAcTeamCpv').text(fmt(res.overall_team_cpv || 0, 2) + ' BDT');
                        $('#kpiAcTotalMrs').text(fmt(res.total_mrs));

                        if (res.lowest_mr) {
                            const lowEmp = res.lowest_mr.employee_id ? ` (${res.lowest_mr.employee_id})` :
                                '';
                            $('#kpiAcLowestMr').text(`${res.lowest_mr.mr_name}${lowEmp}`);
                            $('#kpiAcLowestVal').text(fmt(res.lowest_mr.cpv, 2) + ' BDT');
                        } else {
                            $('#kpiAcLowestMr').text('—');
                            $('#kpiAcLowestVal').text('0 BDT');
                        }

                        allRows = res.rows || [];
                        applySearch();
                    },
                    error: function() {
                        $('#acTableBody').html(
                            '<tr><td colspan="3" class="text-center text-danger py-24">Failed to load report.</td></tr>'
                        );
                    }
                });
            }

            $('#acPeriod').on('change', function() {
                syncPeriodVisibility();
                loadAvgCpv();
            });

            $('#acYear').on('change', loadAvgCpv);
            $('#acPerPage').on('change', function() {
                currentPage = 1;
                renderTable();
            });
            $('#acSearchInput').on('input', applySearch);

            $(document).on('click', '.ac-page-btn', function() {
                currentPage = parseInt($(this).data('page'), 10) || 1;
                renderTable();
            });

            $form.on('submit', function(e) {
                e.preventDefault();
                loadAvgCpv();
            });

            $('#btnResetAc').on('click', function() {
                $('#acPeriod').val('current_quarter');
                $('#acSearchInput').val('');
                syncPeriodVisibility();
                loadAvgCpv();
            });

            $('#btnPrintAc').on('click', function() {
                const rowsToPrint = (filteredRows.length ? filteredRows : allRows).map(r => {
                    const name = r.employee_id ? `${r.mr_name} (${r.employee_id})` : r.mr_name;
                    return [{
                            text: String(r.sl).padStart(2, '0'),
                            align: 'center',
                            className: 'fw-bold'
                        },
                        {
                            text: name,
                            align: 'left',
                            className: 'fw-bold'
                        },
                        {
                            text: fmt(r.cpv, 2),
                            align: 'center',
                            className: 'fw-bold'
                        }
                    ];
                });

                window.ReportPrint.print({
                    title: 'AVERAGE COST PER VISIT',
                    subtitle: `AVERAGE COST PER VISIT: ${fmt(currentFirst10Avg, 2)} (${currentPeriodLabel})`,
                    orientation: 'portrait',
                    columns: ['SL', "MARKETING OFFICER'S NAME", 'MIN. CPV'],
                    rows: rowsToPrint
                });
            });

            $('#btnExportAcCsv').on('click', function() {
                if (!allRows.length) return;
                const lines = [
                    '"AVERAGE COST PER VISIT"',
                    `"AVERAGE COST PER VISIT (1ST 10): ${currentFirst10Avg}"`,
                    `"Period: ${currentPeriodLabel}"`,
                    '',
                    ['SL', "MARKETING OFFICER'S NAME", 'ID', 'MIN. CPV'].join(',')
                ];
                allRows.forEach(r => {
                    lines.push([
                        r.sl,
                        `"${String(r.mr_name || '').replace(/"/g, '""')}"`,
                        `"${String(r.employee_id || '').replace(/"/g, '""')}"`,
                        r.cpv
                    ].join(','));
                });

                const blob = new Blob([lines.join('\n')], {
                    type: 'text/csv;charset=utf-8;'
                });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download =
                    `average_cost_per_visit_${currentPeriodLabel.toLowerCase().replace(/[^a-z0-9]+/g, '_')}.csv`;
                a.click();
                URL.revokeObjectURL(url);
            });

            syncPeriodVisibility();
            loadAvgCpv();
        })();
    </script>
@endsection
