@extends('backend.layouts.master')

@section('meta')
    <title>Category Wise Average Visiting Performance - Field Marketing | {{ config('app.name', 'Field Marketing') }}
    </title>
@endsection


@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-1">Category Wise Average Visiting Performance</h6>
            <p class="text-sm text-secondary-light mb-0">
                All MRs ranked Top to Low by single or custom category selection, with Top-10 average calculation.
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
            <form id="catAvgForm" action="{{ route('report.field-marketing.category-average.ajax') }}" method="POST"
                onsubmit="return false;">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label for="caPeriod" class="form-label fw-medium mb-1">Quarter / Period</label>
                        <select id="caPeriod" name="period" class="form-select">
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

                    <div class="col-xl-2 col-lg-2 col-md-6 d-none" id="caYearWrap">
                        <label for="caYear" class="form-label fw-medium mb-1">Year</label>
                        <select id="caYear" name="year" class="form-select">
                            @foreach ($years as $yr)
                                <option value="{{ $yr }}" @selected((int) $yr === (int) $currentYear)>{{ $yr }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-none ca-custom-wrap">
                        <label for="caStartDate" class="form-label fw-medium mb-1">Start Date</label>
                        <input type="date" id="caStartDate" name="start_date" class="form-control"
                            value="{{ now()->firstOfQuarter()->toDateString() }}">
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-none ca-custom-wrap">
                        <label for="caEndDate" class="form-label fw-medium mb-1">End Date</label>
                        <input type="date" id="caEndDate" name="end_date" class="form-control"
                            value="{{ now()->lastOfQuarter()->toDateString() }}">
                    </div>

                    <div class="col-xl-5 col-lg-6 col-md-12">
                        <label class="form-label fw-medium mb-1 d-block">Select Categories (Single or Multiple)</label>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach (['school' => 'School', 'college' => 'College', 'coaching' => 'Coaching', 'batch' => 'Batch', 'teacher' => 'Teacher'] as $val => $lbl)
                                <div class="form-check form-check-inline m-0">
                                    <input class="form-check-input ca-cat-check" type="checkbox" name="categories[]"
                                        id="cat_{{ $val }}" value="{{ $val }}"
                                        {{ in_array($val, ['school', 'college'], true) ? 'checked' : '' }}>
                                    <label class="form-check-label text-sm"
                                        for="cat_{{ $val }}">{{ $lbl }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="col-xl-auto col-md-12 d-flex gap-2">
                        <button type="submit" id="btnApplyCa"
                            class="btn btn-primary px-16 py-9 d-inline-flex align-items-center gap-1">
                            <iconify-icon icon="solar:filter-outline" class="text-lg"></iconify-icon>
                            Apply
                        </button>
                        <button type="button" id="btnResetCa" class="btn btn-outline-secondary px-14 py-9">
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
                            <p class="fw-medium text-primary-light mb-1">Top 10 Average Visit</p>
                            <h5 class="mb-0 fw-bold text-danger-main" id="kpiCaTop10Avg">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-cyan rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:ranking-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0" id="kpiCaCatHint">
                        Average of 1st 10 MRs
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-2 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Top Performer</p>
                            <h6 class="mb-0 fw-bold text-dark" id="kpiCaTopMr">—</h6>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-purple rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:cup-star-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Highest count: <span id="kpiCaTopCount">0</span>
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-3 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Total Selected Visits</p>
                            <h5 class="mb-0 fw-bold" id="kpiCaTotalVisits">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-warning-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:map-point-wave-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Combined across all MRs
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
                            <h5 class="mb-0 fw-bold text-success-main" id="kpiCaTotalMrs">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-success-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:users-group-rounded-outline"
                                class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Sorted Top to Low
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Table Card --}}
    <div class="card radius-12">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h6 class="card-title mb-0 fw-semibold">Visiting Performance Ranking</h6>
                <span class="badge bg-danger-focus text-danger-main px-10 py-4 radius-6 text-xs fw-semibold"
                    id="caAvgBadge">AVERAGE VISIT: 0</span>
                <span class="badge bg-primary-50 text-primary-600 px-10 py-4 radius-6 text-xs" id="caPeriodBadge">Current
                    Quarter</span>
            </div>

            <div class="d-flex align-items-center gap-2 d-print-none flex-wrap">
                <select id="caPerPage" class="form-select form-select-sm" style="width: 90px;">
                    <option value="10">10</option>
                    <option value="25" selected>25</option>
                    <option value="50">50</option>
                    <option value="all">All</option>
                </select>
                <input type="text" id="caSearchInput" class="form-control form-control-sm" style="width: 200px;"
                    placeholder="Search MR or ID...">
                <button type="button" id="btnExportCaCsv"
                    class="btn btn-outline-success btn-sm px-12 py-6 radius-8 d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="solar:file-download-outline" class="text-base"></iconify-icon>
                    Export CSV
                </button>
                <button type="button" id="btnPrintCa"
                    class="btn btn-outline-warning btn-sm px-12 py-6 radius-8 d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="solar:printer-outline" class="text-base"></iconify-icon>
                    Print
                </button>
            </div>
        </div>

        <div class="card-body">
            {{-- Custom Printable Header (kept commented for separate download/print format)
            <div class="text-center mb-20">
                <h5 class="fw-bold mb-2">CATEGORY WISE AVERAGE VISITING PERFORMANCE</h5>
                <div class="fw-semibold" id="caPrintSubtitle">AVERAGE VISIT: 0</div>
            </div>
            --}}

            <div class="table-responsive">
                <table class="table bordered-table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th style="width: 65px;" class="text-center">SL</th>
                            <th>MARKETING OFFICER'S NAME</th>
                            <th class="text-center" id="thCaCategory">SCHOOL - COLLEGE</th>
                        </tr>
                    </thead>
                    <tbody id="caTableBody">
                        <tr>
                            <td colspan="3" class="text-center text-muted py-24">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-16 d-print-none"
                id="caPaginationBar">
                <div class="text-xs text-muted" id="caPageInfo"></div>
                <div class="d-flex gap-1" id="caPageButtons"></div>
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
            const $form = $('#catAvgForm');
            let allRows = [];
            let filteredRows = [];
            let currentPage = 1;
            let currentCatLabel = 'SCHOOL - COLLEGE';
            let currentPeriodLabel = 'Current Quarter';
            let currentTop10Avg = 0;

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
                const p = $('#caPeriod').val();
                const showYear = ['q1', 'q2', 'q3', 'q4', 'all_quarters'].includes(p);
                const showCustom = p === 'custom';
                $('#caYearWrap').toggleClass('d-none', !showYear);
                $('.ca-custom-wrap').toggleClass('d-none', !showCustom);
            }

            function renderTable() {
                const perPageVal = $('#caPerPage').val();
                const perPage = perPageVal === 'all' ? Math.max(1, filteredRows.length) : parseInt(perPageVal, 10);
                const totalPages = Math.max(1, Math.ceil(filteredRows.length / perPage));
                if (currentPage > totalPages) currentPage = totalPages;

                const startIdx = (currentPage - 1) * perPage;
                const pageRows = filteredRows.slice(startIdx, startIdx + perPage);

                if (!pageRows.length) {
                    $('#caTableBody').html(
                        '<tr><td colspan="3" class="text-center text-muted py-24">No representatives found.</td></tr>'
                    );
                    $('#caPageInfo').text('');
                    $('#caPageButtons').html('');
                    return;
                }

                const html = pageRows.map(r => {
                    const emp = r.employee_id ? ` (${esc(r.employee_id)})` : '';
                    const topBadge = r.sl <= 10 ?
                        ' <span class="badge bg-success-100 text-success-600 ms-1 text-xs">Top 10</span>' : '';
                    return `
                        <tr>
                            <td class="text-center fw-semibold">${String(r.sl).padStart(2, '0')}</td>
                            <td><span class="fw-semibold text-dark">${esc(r.mr_name)}${emp}</span>${topBadge}</td>
                            <td class="text-center fw-bold text-primary">${fmt(r.visit_count)}</td>
                        </tr>
                    `;
                }).join('');
                $('#caTableBody').html(html);

                $('#caPageInfo').text(
                    `Showing ${startIdx + 1} to ${startIdx + pageRows.length} of ${filteredRows.length} entries`
                );

                let btns = '';
                for (let p = 1; p <= totalPages; p++) {
                    const cls = p === currentPage ? 'btn-primary' : 'btn-outline-secondary';
                    btns +=
                        `<button type="button" class="btn btn-sm ${cls} ca-page-btn" data-page="${p}">${p}</button>`;
                }
                $('#caPageButtons').html(btns);
            }

            function applySearch() {
                const q = ($('#caSearchInput').val() || '').trim().toLowerCase();
                filteredRows = !q ? allRows : allRows.filter(r =>
                    String(r.mr_name || '').toLowerCase().includes(q) ||
                    String(r.employee_id || '').toLowerCase().includes(q)
                );
                currentPage = 1;
                renderTable();
            }

            function loadCategoryAvg() {
                if (!$('.ca-cat-check:checked').length) {
                    $('#cat_school').prop('checked', true);
                }

                $.ajax({
                    url: $form.attr('action'),
                    type: 'POST',
                    data: $form.serialize(),
                    success: function(res) {
                        currentCatLabel = res.category_label || 'SCHOOL - COLLEGE';
                        currentPeriodLabel = res.period_label || 'Current Quarter';
                        currentTop10Avg = res.top10_average || 0;

                        $('#thCaCategory').text(currentCatLabel);
                        $('#caPeriodBadge').text(currentPeriodLabel);
                        $('#caAvgBadge').text(
                            `AVERAGE ${currentCatLabel} VISIT: ${fmt(currentTop10Avg, 2)}`);

                        $('#kpiCaTop10Avg').text(fmt(currentTop10Avg, 2));
                        $('#kpiCaCatHint').text(`${currentCatLabel} (1st 10 MRs Avg)`);
                        $('#kpiCaTotalVisits').text(fmt(res.total_visits));
                        $('#kpiCaTotalMrs').text(fmt(res.total_mrs));

                        if (res.top_mr) {
                            const topEmp = res.top_mr.employee_id ? ` (${res.top_mr.employee_id})` : '';
                            $('#kpiCaTopMr').text(`${res.top_mr.mr_name}${topEmp}`);
                            $('#kpiCaTopCount').text(fmt(res.top_mr.visit_count));
                        } else {
                            $('#kpiCaTopMr').text('—');
                            $('#kpiCaTopCount').text('0');
                        }

                        allRows = res.rows || [];
                        applySearch();
                    },
                    error: function() {
                        $('#caTableBody').html(
                            '<tr><td colspan="3" class="text-center text-danger py-24">Failed to load report.</td></tr>'
                        );
                    }
                });
            }

            $('#caPeriod').on('change', function() {
                syncPeriodVisibility();
                loadCategoryAvg();
            });

            $('#caYear, .ca-cat-check').on('change', loadCategoryAvg);
            $('#caPerPage').on('change', function() {
                currentPage = 1;
                renderTable();
            });
            $('#caSearchInput').on('input', applySearch);

            $(document).on('click', '.ca-page-btn', function() {
                currentPage = parseInt($(this).data('page'), 10) || 1;
                renderTable();
            });

            $form.on('submit', function(e) {
                e.preventDefault();
                loadCategoryAvg();
            });

            $('#btnResetCa').on('click', function() {
                $('#caPeriod').val('current_quarter');
                $('.ca-cat-check').prop('checked', false);
                $('#cat_school, #cat_college').prop('checked', true);
                $('#caSearchInput').val('');
                syncPeriodVisibility();
                loadCategoryAvg();
            });

            $('#btnPrintCa').on('click', function() {
                const rowsToPrint = (filteredRows.length ? filteredRows : allRows).map(r => {
                    const name = r.employee_id ? `${r.mr_name} (${r.employee_id})` : r.mr_name;
                    return [
                        { text: String(r.sl).padStart(2, '0'), align: 'center', className: 'fw-bold' },
                        { text: name, align: 'left', className: 'fw-bold' },
                        { text: fmt(r.visit_count), align: 'center', className: 'fw-bold' }
                    ];
                });

                window.ReportPrint.print({
                    title: 'CATEGORY WISE AVERAGE VISITING PERFORMANCE',
                    subtitle: `AVERAGE ${currentCatLabel} VISIT: ${fmt(currentTop10Avg, 2)} (${currentPeriodLabel})`,
                    orientation: 'portrait',
                    columns: ['SL', "MARKETING OFFICER'S NAME", currentCatLabel],
                    rows: rowsToPrint
                });
            });

            $('#btnExportCaCsv').on('click', function() {
                if (!allRows.length) return;
                const lines = [
                    '"CATEGORY WISE AVERAGE VISITING PERFORMANCE"',
                    `"AVERAGE ${currentCatLabel} VISIT: ${currentTop10Avg}"`,
                    `"Period: ${currentPeriodLabel}"`,
                    '',
                    ['SL', "MARKETING OFFICER'S NAME", 'ID', currentCatLabel].join(',')
                ];
                allRows.forEach(r => {
                    lines.push([
                        r.sl,
                        `"${String(r.mr_name || '').replace(/"/g, '""')}"`,
                        `"${String(r.employee_id || '').replace(/"/g, '""')}"`,
                        r.visit_count
                    ].join(','));
                });

                const blob = new Blob([lines.join('\n')], {
                    type: 'text/csv;charset=utf-8;'
                });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download =
                    `category_wise_visiting_${currentPeriodLabel.toLowerCase().replace(/[^a-z0-9]+/g, '_')}.csv`;
                a.click();
                URL.revokeObjectURL(url);
            });

            syncPeriodVisibility();
            loadCategoryAvg();
        })();
    </script>
@endsection
