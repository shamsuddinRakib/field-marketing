@extends('backend.layouts.master')

@section('meta')
    <title>MR Performance Leaderboard - Field Marketing | {{ config('app.name', 'Field Marketing') }}</title>
    <style>
        #mrLbForm .select2-container {
            width: 100% !important;
        }

        #mrLbForm .select2-container--default .select2-selection--single {
            height: 40px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            display: flex;
            align-items: center;
        }

        #mrLbForm .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px;
            padding-left: 12px;
            padding-right: 30px;
        }

        #mrLbForm .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 38px;
        }
    </style>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-1">MR Performance Leaderboard</h6>
            <p class="text-sm text-secondary-light mb-0">
                Overall MR ranking by School, College, Coaching, Batch visits, CPV &amp; CPTV (High-to-Low &amp; Low-to-High with Top-10 averages).
            </p>
        </div>
        <div class="d-flex align-items-center gap-2 d-print-none">
            <a href="{{ route('report.field-marketing.mr-performance') }}"
                class="btn btn-outline-primary btn-sm px-12 py-8 radius-8 d-inline-flex align-items-center gap-1">
                <iconify-icon icon="solar:chart-square-outline" class="text-lg"></iconify-icon>
                MR Performance List
            </a>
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
            <form id="mrLbForm" action="{{ route('report.mr-performance-leaderboard.ajax') }}" method="POST"
                onsubmit="return false;">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label for="lbPeriod" class="form-label fw-medium mb-1">Quarter / Period</label>
                        <select id="lbPeriod" name="period" class="form-select">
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

                    <div class="col-xl-2 col-lg-2 col-md-6 d-none" id="lbYearWrap">
                        <label for="lbYear" class="form-label fw-medium mb-1">Year</label>
                        <select id="lbYear" name="year" class="form-select">
                            @foreach ($years as $yr)
                                <option value="{{ $yr }}" @selected((int) $yr === (int) $currentYear)>{{ $yr }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-none lb-custom-wrap">
                        <label for="lbStartDate" class="form-label fw-medium mb-1">Start Date</label>
                        <input type="date" id="lbStartDate" name="start_date" class="form-control"
                            value="{{ now()->firstOfQuarter()->toDateString() }}">
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-none lb-custom-wrap">
                        <label for="lbEndDate" class="form-label fw-medium mb-1">End Date</label>
                        <input type="date" id="lbEndDate" name="end_date" class="form-control"
                            value="{{ now()->lastOfQuarter()->toDateString() }}">
                    </div>

                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label for="lbUserFilter" class="form-label fw-medium mb-1">Representative</label>
                        <select id="lbUserFilter" name="user_id" class="form-select js-s2-ajax"
                            data-url="{{ route('marketing-representative.marketing-representatives.select2') }}"
                            data-placeholder="All Representatives" data-allow-clear="true">
                            <option value="">All Representatives</option>
                        </select>
                    </div>

                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label for="lbSortBy" class="form-label fw-medium mb-1">Rank By Metric</label>
                        <select id="lbSortBy" name="sort_by" class="form-select">
                            <option value="visits" selected>Selected Category Visits</option>
                            <option value="school_college">School + College Visits</option>
                            <option value="coaching_batch">Coaching + Batch Visits</option>
                            <option value="cpv">CPV (Cost Per Visit)</option>
                            <option value="cptv">CPTV (Cost Per Teaching Visit)</option>
                        </select>
                    </div>

                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label for="lbSortDir" class="form-label fw-medium mb-1">Order</label>
                        <select id="lbSortDir" name="sort_dir" class="form-select">
                            <option value="desc" selected>High to Low</option>
                            <option value="asc">Low to High</option>
                        </select>
                    </div>

                    <div class="col-xl-auto col-lg-6 col-md-12">
                        <label class="form-label fw-medium mb-1 d-block">Categories (Grouped)</label>
                        <div class="d-inline-flex flex-wrap align-items-center gap-4 px-14 border radius-8 bg-neutral-50"
                            style="min-height: 40px;">
                            @foreach (['school_college' => 'School + College', 'coaching_batch' => 'Coaching + Batch'] as $val => $lbl)
                                <div class="form-check style-check d-flex align-items-center gap-2 m-0">
                                    <input class="form-check-input lb-cat-check m-0" type="checkbox" name="categories[]"
                                        id="lb_cat_{{ $val }}" value="{{ $val }}" checked>
                                    <label class="form-check-label text-sm fw-medium mb-0 cursor-pointer"
                                        for="lb_cat_{{ $val }}">{{ $lbl }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="col-xl-auto col-md-12 d-flex align-items-center gap-2">
                        <button type="submit" id="btnApplyLb"
                            class="btn btn-primary px-16 py-9 d-inline-flex align-items-center gap-1">
                            <iconify-icon icon="solar:filter-outline" class="text-lg"></iconify-icon>
                            Apply
                        </button>
                        <button type="button" id="btnResetLb" class="btn btn-outline-secondary px-14 py-9">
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
                            <p class="fw-medium text-primary-light mb-1">Top-10 Visit Average</p>
                            <h5 class="mb-0 fw-bold" id="kpiLbTop10Visit">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-cyan rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:ranking-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Total MRs: <strong id="kpiLbTotalMrs">0</strong>
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-2 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">School+College / Coaching+Batch</p>
                            <h5 class="mb-0 fw-bold">
                                <span id="kpiLbScCol">0</span>
                                <span class="text-xs fw-normal text-muted">/ <span id="kpiLbCoBat">0</span></span>
                            </h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-purple rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:buildings-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Unique Inst: <strong id="kpiLbUniqueInst">0</strong> | Unique Teacher: <strong id="kpiLbUniqueT">0</strong>
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-3 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">1st 10 Avg CPV (Low to High)</p>
                            <h5 class="mb-0 fw-bold" id="kpiLbFirst10Cpv">0.00</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-warning rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:graph-down-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Team Avg CPV: <strong id="kpiLbTeamCpv">0.00</strong> BDT
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-4 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">1st 10 Avg CPTV (Low to High)</p>
                            <h5 class="mb-0 fw-bold" id="kpiLbFirst10Cptv">0.00</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-success-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:wallet-money-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Team Avg CPTV: <strong id="kpiLbTeamCptv">0.00</strong> BDT
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Leaderboard Table --}}
    <div class="card radius-12">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h6 class="card-title mb-0 fw-semibold">MR Performance Leaderboard</h6>
                <span class="badge bg-primary-50 text-primary-600 px-10 py-4 radius-6 text-xs" id="lbPeriodLabel">Current
                    Quarter</span>
            </div>
            <div class="d-flex align-items-center gap-2 d-print-none flex-wrap">
                <input type="text" id="lbSearchInput" class="form-control form-control-sm" style="width: 210px;"
                    placeholder="Search MR or ID...">
                <button type="button" id="btnExportLbCsv"
                    class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="mdi:file-excel-outline" class="text-lg"></iconify-icon>
                    Export CSV
                </button>
                <button type="button" id="btnPrintLb"
                    class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="solar:printer-outline" class="text-lg"></iconify-icon>
                    Print
                </button>
            </div>
        </div>
        <div class="card-body table-responsive">
            <table class="table bordered-table table-hover align-middle mb-0" id="mrLeaderboardTable">
                <thead>
                    <tr>
                        <th style="width: 70px;">Rank</th>
                        <th>Representative</th>
                        <th class="text-center">School</th>
                        <th class="text-center">College</th>
                        <th class="text-center bg-primary-50">School+College</th>
                        <th class="text-center">Coaching</th>
                        <th class="text-center">Batch</th>
                        <th class="text-center bg-info-50">Coaching+Batch</th>
                        <th class="text-center">Selected Visits</th>
                        <th class="text-center">Unique Teacher</th>
                        <th class="text-end">Expense (BDT)</th>
                        <th class="text-end">CPV</th>
                        <th class="text-end">CPTV</th>
                    </tr>
                </thead>
                <tbody id="mrLeaderboardBody">
                    <tr>
                        <td colspan="13" class="text-center py-4 text-muted">Loading leaderboard...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section('script')
    <script>
        (function() {
            window.S2 && window.S2.auto && window.S2.auto();
            if ($.fn.select2) {
                $('#lbPeriod').select2({ width: '100%', minimumResultsForSearch: Infinity });
                $('#lbSortBy').select2({ width: '100%', minimumResultsForSearch: Infinity });
                $('#lbSortDir').select2({ width: '100%', minimumResultsForSearch: Infinity });
            }

            const $form = $('#mrLbForm');
            const $period = $('#lbPeriod');
            const $yearWrap = $('#lbYearWrap');
            const $customWrap = $('.lb-custom-wrap');
            const $sortBy = $('#lbSortBy');
            const $sortDir = $('#lbSortDir');
            const $tbody = $('#mrLeaderboardBody');
            let allRows = [];
            let filteredRows = [];
            let currentLabel = '';

            function togglePeriodInputs() {
                const val = $period.val();
                const showYear = ['q1', 'q2', 'q3', 'q4', 'all_quarters'].includes(val);
                const showCustom = val === 'custom';
                $yearWrap.toggleClass('d-none', !showYear);
                $customWrap.toggleClass('d-none', !showCustom);
            }

            $period.on('change', togglePeriodInputs);

            $sortBy.on('change', function() {
                const metric = $(this).val();
                if (metric === 'cpv' || metric === 'cptv') {
                    $sortDir.val('asc').trigger('change.select2');
                } else {
                    $sortDir.val('desc').trigger('change.select2');
                }
            });

            function esc(str) {
                return String(str ?? '').replace(/[&<>"']/g, s => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                }[s]));
            }

            function rankBadge(rank) {
                if (rank === 1) return '<span class="badge bg-warning-600 text-white px-10 py-4 radius-4">#1</span>';
                if (rank === 2) return '<span class="badge bg-secondary text-white px-10 py-4 radius-4">#2</span>';
                if (rank === 3) return '<span class="badge bg-info-600 text-white px-10 py-4 radius-4">#3</span>';
                return '<span class="fw-semibold text-muted">#' + rank + '</span>';
            }

            function renderRows(rows) {
                if (!rows.length) {
                    $tbody.html('<tr><td colspan="13" class="text-center py-4 text-muted">No data found for the selected filters.</td></tr>');
                    return;
                }

                let html = '';
                rows.forEach(function(r) {
                    html += `
                        <tr>
                            <td>${rankBadge(r.rank)}</td>
                            <td>
                                <div class="fw-semibold">${esc(r.mr_name)}</div>
                                ${r.employee_id ? `<small class="text-muted">${esc(r.employee_id)}</small>` : ''}
                            </td>
                            <td class="text-center">${r.school}</td>
                            <td class="text-center">${r.college}</td>
                            <td class="text-center fw-semibold bg-primary-50">${r.school_college}</td>
                            <td class="text-center">${r.coaching}</td>
                            <td class="text-center">${r.batch}</td>
                            <td class="text-center fw-semibold bg-info-50">${r.coaching_batch}</td>
                            <td class="text-center"><span class="badge bg-primary-600 text-white px-8 py-4 radius-4">${r.selected_visits}</span></td>
                            <td class="text-center">${r.unique_teacher}</td>
                            <td class="text-end">${Number(r.total_expense || 0).toFixed(2)}</td>
                            <td class="text-end fw-semibold">${Number(r.cpv || 0).toFixed(2)}</td>
                            <td class="text-end fw-semibold">${Number(r.cptv || 0).toFixed(2)}</td>
                        </tr>
                    `;
                });
                $tbody.html(html);
            }

            function applySearch() {
                const q = ($('#lbSearchInput').val() || '').trim().toLowerCase();
                filteredRows = q === ''
                    ? allRows
                    : allRows.filter(r =>
                        String(r.mr_name || '').toLowerCase().includes(q) ||
                        String(r.employee_id || '').toLowerCase().includes(q)
                    );
                renderRows(filteredRows);
            }

            function loadLeaderboard() {
                if ($('.lb-cat-check:checked').length === 0) {
                    $('.lb-cat-check').prop('checked', true);
                }

                $tbody.html('<tr><td colspan="13" class="text-center py-4 text-muted">Loading...</td></tr>');

                $.ajax({
                    url: $form.attr('action'),
                    type: 'POST',
                    data: $form.serialize(),
                    dataType: 'json',
                    success: function(res) {
                        const s = res.summary || {};
                        currentLabel = res.period_label || 'Current Quarter';
                        $('#lbPeriodLabel').text(currentLabel);
                        $('#kpiLbTop10Visit').text(Number(s.top10_visit_avg || 0).toFixed(2));
                        $('#kpiLbTotalMrs').text(s.total_mrs || 0);
                        $('#kpiLbScCol').text(s.total_school_college || 0);
                        $('#kpiLbCoBat').text(s.total_coaching_batch || 0);
                        $('#kpiLbUniqueInst').text(s.total_unique_institutions || 0);
                        $('#kpiLbUniqueT').text(s.total_unique_teachers || 0);
                        $('#kpiLbFirst10Cpv').text(Number(s.first10_cpv_avg || 0).toFixed(2));
                        $('#kpiLbTeamCpv').text(Number(s.avg_cpv || 0).toFixed(2));
                        $('#kpiLbFirst10Cptv').text(Number(s.first10_cptv_avg || 0).toFixed(2));
                        $('#kpiLbTeamCptv').text(Number(s.avg_cptv || 0).toFixed(2));

                        allRows = res.rows || [];
                        applySearch();
                    },
                    error: function() {
                        $tbody.html('<tr><td colspan="13" class="text-center py-4 text-danger">Failed to load leaderboard data.</td></tr>');
                    }
                });
            }

            $form.on('submit', function(e) {
                e.preventDefault();
                loadLeaderboard();
            });

            $('#lbSearchInput').on('input', applySearch);

            $('#btnResetLb').on('click', function() {
                $period.val('current_quarter').trigger('change');
                $('#lbUserFilter').val(null).trigger('change');
                $('#lbSearchInput').val('');
                $('.lb-cat-check').prop('checked', true);
                $sortBy.val('visits').trigger('change.select2');
                $sortDir.val('desc').trigger('change.select2');
                loadLeaderboard();
            });

            $('#btnPrintLb').on('click', function() {
                const sourceRows = filteredRows.length ? filteredRows : allRows;
                const rowsToPrint = sourceRows.map(function(r) {
                    const name = r.employee_id ? `${r.mr_name} (${r.employee_id})` : r.mr_name;
                    return [
                        { text: '#' + r.rank, align: 'center', className: 'fw-bold' },
                        { text: name, align: 'left', className: 'fw-bold' },
                        { text: String(r.school), align: 'center' },
                        { text: String(r.college), align: 'center' },
                        { text: String(r.school_college), align: 'center', className: 'fw-bold' },
                        { text: String(r.coaching), align: 'center' },
                        { text: String(r.batch), align: 'center' },
                        { text: String(r.coaching_batch), align: 'center', className: 'fw-bold' },
                        { text: String(r.selected_visits), align: 'center', className: 'fw-bold' },
                        { text: String(r.unique_teacher), align: 'center' },
                        { text: Number(r.total_expense || 0).toFixed(2), align: 'right' },
                        { text: Number(r.cpv || 0).toFixed(2), align: 'right', className: 'fw-bold' },
                        { text: Number(r.cptv || 0).toFixed(2), align: 'right', className: 'fw-bold' }
                    ];
                });

                window.ReportPrint.print({
                    title: 'MR PERFORMANCE LEADERBOARD',
                    subtitle: currentLabel,
                    orientation: 'landscape',
                    columns: [
                        'Rank', "MARKETING OFFICER'S NAME", 'School', 'College', 'School+College',
                        'Coaching', 'Batch', 'Coaching+Batch', 'Selected Visits',
                        'Unique Teacher', 'Expense (BDT)', 'CPV', 'CPTV'
                    ],
                    rows: rowsToPrint
                });
            });

            $('#btnExportLbCsv').on('click', function() {
                const sourceRows = filteredRows.length ? filteredRows : allRows;
                if (!sourceRows.length) return;
                const lines = [
                    '"MR PERFORMANCE LEADERBOARD"',
                    `"${currentLabel}"`,
                    '',
                    ['Rank', 'MR Name', 'ID', 'School', 'College', 'School+College', 'Coaching', 'Batch',
                        'Coaching+Batch', 'Selected Visits', 'Unique Teacher', 'Expense (BDT)', 'CPV', 'CPTV'
                    ].join(',')
                ];
                sourceRows.forEach(function(r) {
                    lines.push([
                        r.rank,
                        `"${String(r.mr_name || '').replace(/"/g, '""')}"`,
                        `"${String(r.employee_id || '').replace(/"/g, '""')}"`,
                        r.school, r.college, r.school_college, r.coaching, r.batch, r.coaching_batch,
                        r.selected_visits, r.unique_teacher,
                        Number(r.total_expense || 0).toFixed(2),
                        Number(r.cpv || 0).toFixed(2),
                        Number(r.cptv || 0).toFixed(2)
                    ].join(','));
                });

                const blob = new Blob([lines.join('\n')], {
                    type: 'text/csv;charset=utf-8;'
                });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `mr_performance_leaderboard_${currentLabel.toLowerCase().replace(/[^a-z0-9]+/g, '_')}.csv`;
                a.click();
                URL.revokeObjectURL(url);
            });

            togglePeriodInputs();
            loadLeaderboard();
        })();
    </script>
@endsection
