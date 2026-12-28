@extends('backend.layouts.master')

@section('meta')
    <title>MR Performance List - Field Marketing | {{ config('app.name', 'Field Marketing') }}</title>
    
    <style>
        #mrPerfForm .select2-container {
            width: 100% !important;
        }

        #mrPerfForm .select2-container--default .select2-selection--single {
            height: 40px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            display: flex;
            align-items: center;
        }

        #mrPerfForm .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px;
            padding-left: 12px;
            padding-right: 30px;
        }

        #mrPerfForm .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 38px;
        }

        #mrPerfForm .select2-container--default .select2-selection--single .select2-selection__clear {
            position: relative;
            z-index: 2;
            margin-right: 4px;
        }
    </style>
@endsection



@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-1">Marketing Representatives Performance</h6>
            <p class="text-sm text-secondary-light mb-0">
                Individual MR breakdown: School, College, Coaching, Batch, Teacher, Raw Teacher, CPV, CPTV &amp; Feedback.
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
            <form id="mrPerfForm" action="{{ route('report.field-marketing.mr-performance.ajax') }}" method="POST"
                onsubmit="return false;">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label for="mpPeriod" class="form-label fw-medium mb-1">Quarter / Period</label>
                        <select id="mpPeriod" name="period" class="form-select">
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

                    <div class="col-xl-2 col-lg-2 col-md-6 d-none" id="mpYearWrap">
                        <label for="mpYear" class="form-label fw-medium mb-1">Year</label>
                        <select id="mpYear" name="year" class="form-select">
                            @foreach ($years as $yr)
                                <option value="{{ $yr }}" @selected((int) $yr === (int) $currentYear)>{{ $yr }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-none mp-custom-wrap">
                        <label for="mpStartDate" class="form-label fw-medium mb-1">Start Date</label>
                        <input type="date" id="mpStartDate" name="start_date" class="form-control"
                            value="{{ now()->firstOfQuarter()->toDateString() }}">
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-none mp-custom-wrap">
                        <label for="mpEndDate" class="form-label fw-medium mb-1">End Date</label>
                        <input type="date" id="mpEndDate" name="end_date" class="form-control"
                            value="{{ now()->lastOfQuarter()->toDateString() }}">
                    </div>

                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label for="mpUserFilter" class="form-label fw-medium mb-1">Representative</label>
                        <select id="mpUserFilter" name="user_id" class="form-select js-s2-ajax"
                            data-url="{{ route('marketing-representative.marketing-representatives.select2') }}"
                            data-placeholder="All Representatives" data-allow-clear="true">
                            <option value="">All Representatives</option>
                        </select>
                    </div>

                    <div class="col-xl-auto col-md-12 d-flex gap-2">
                        <button type="submit" id="btnApplyMp"
                            class="btn btn-primary px-16 py-9 d-inline-flex align-items-center gap-1">
                            <iconify-icon icon="solar:filter-outline" class="text-lg"></iconify-icon>
                            Apply
                        </button>
                        <button type="button" id="btnResetMp" class="btn btn-outline-secondary px-14 py-9">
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
                            <p class="fw-medium text-primary-light mb-1">Unique Institutions</p>
                            <h5 class="mb-0 fw-bold" id="kpiMpInst">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-cyan rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:buildings-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Unique institutions (excl. Library)
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-2 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Unique / Raw Teachers</p>
                            <h5 class="mb-0 fw-bold"><span id="kpiMpUniqueT">0</span> <span
                                    class="text-xs fw-normal text-muted">/ <span id="kpiMpRawT">0</span></span></h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-purple rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="mdi:account-tie-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Unique teachers vs Raw teacher visits
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-3 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Average CPV</p>
                            <h5 class="mb-0 fw-bold" id="kpiMpAvgCpv">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-warning-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:chart-2-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Posted Expense ÷ Unique Institutions
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-4 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Average CPTV</p>
                            <h5 class="mb-0 fw-bold text-success-main" id="kpiMpAvgCptv">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-success-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:wallet-money-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Posted Expense ÷ Unique Teachers
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Table Card --}}
    <div class="card radius-12">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h6 class="card-title mb-0 fw-semibold">MR Performance List</h6>
                <span class="badge bg-primary-50 text-primary-600 px-10 py-4 radius-6 text-xs" id="mpPeriodBadge">Current
                    Quarter</span>
            </div>

            <div class="d-flex align-items-center gap-2 d-print-none flex-wrap">
                <input type="text" id="mpSearchInput" class="form-control form-control-sm" style="width: 210px;"
                    placeholder="Search MR or ID...">
                <button type="button" id="btnExportMpCsv"
                    class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="mdi:file-excel-outline" class="text-lg"></iconify-icon>
                    Export CSV
                </button>
                <button type="button" id="btnPrintMp"
                    class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="solar:printer-outline" class="text-lg"></iconify-icon>
                    Print
                </button>
            </div>
        </div>

        <div class="card-body">
            {{-- Custom Printable Header (kept commented for separate download/print format)
            <div class="text-center mb-20">
                <h5 class="fw-bold mb-2">MARKETING REPRESENTATIVES PERFORMANCE</h5>
            </div>
            --}}

            <div class="table-responsive">
                <table class="table bordered-table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th style="width: 55px;" class="text-center">SL</th>
                            <th>MR Name</th>
                            <th class="text-center">School</th>
                            <th class="text-center">College</th>
                            <th class="text-center">Coaching</th>
                            <th class="text-center">Batch</th>
                            <th class="text-center">Teacher (Unique)</th>
                            <th class="text-center">Raw Teacher</th>
                            <th class="text-end">CPV</th>
                            <th class="text-end">CPTV</th>
                            <th class="text-center">Teachers Feedback</th>
                        </tr>
                    </thead>
                    <tbody id="mpTableBody">
                        <tr>
                            <td colspan="11" class="text-center text-muted py-24">Loading...</td>
                        </tr>
                    </tbody>
                </table>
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
            if ($.fn.select2) {
                $('#mpPeriod').select2({
                    width: '100%'
                });
            }

            const $form = $('#mrPerfForm');
            let allRows = [];
            let currentLabel = 'Current Quarter';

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
                const p = $('#mpPeriod').val();
                const showYear = ['q1', 'q2', 'q3', 'q4', 'all_quarters'].includes(p);
                const showCustom = p === 'custom';
                $('#mpYearWrap').toggleClass('d-none', !showYear);
                $('.mp-custom-wrap').toggleClass('d-none', !showCustom);
            }

            function renderRows(rows) {
                if (!rows.length) {
                    $('#mpTableBody').html(
                        '<tr><td colspan="11" class="text-center text-muted py-24">No representatives found.</td></tr>'
                    );
                    return;
                }

                const html = rows.map((r, idx) => {
                    const empBadge = r.employee_id ?
                        ` <span class="badge bg-neutral-100 text-dark ms-1">${esc(r.employee_id)}</span>` : '';
                    return `
                        <tr>
                            <td class="text-center">${idx + 1}</td>
                            <td><span class="fw-semibold text-dark">${esc(r.mr_name)}</span>${empBadge}</td>
                            <td class="text-center">${fmt(r.school)}</td>
                            <td class="text-center">${fmt(r.college)}</td>
                            <td class="text-center">${fmt(r.coaching)}</td>
                            <td class="text-center">${fmt(r.batch)}</td>
                            <td class="text-center fw-semibold text-primary">${fmt(r.unique_teacher)}</td>
                            <td class="text-center">${fmt(r.raw_teacher)}</td>
                            <td class="text-end fw-semibold">${fmt(r.cpv, 2)}</td>
                            <td class="text-end fw-semibold text-success-main">${fmt(r.cptv, 2)}</td>
                            <td class="text-center text-muted">${esc(r.feedback || '')}</td>
                        </tr>
                    `;
                }).join('');

                $('#mpTableBody').html(html);
            }

            function applySearch() {
                const q = ($('#mpSearchInput').val() || '').trim().toLowerCase();
                if (!q) {
                    renderRows(allRows);
                    return;
                }
                const filtered = allRows.filter(r =>
                    String(r.mr_name || '').toLowerCase().includes(q) ||
                    String(r.employee_id || '').toLowerCase().includes(q)
                );
                renderRows(filtered);
            }

            function loadMrPerf() {
                $.ajax({
                    url: $form.attr('action'),
                    type: 'POST',
                    data: $form.serialize(),
                    success: function(res) {
                        currentLabel = res.period_label || 'Current Quarter';
                        $('#mpPeriodBadge').text(currentLabel);

                        const s = res.summary || {};
                        $('#kpiMpInst').text(fmt(s.total_unique_institutions ?? s.total_institutions));
                        $('#kpiMpUniqueT').text(fmt(s.total_unique_teachers));
                        $('#kpiMpRawT').text(fmt(s.total_raw_teachers));
                        $('#kpiMpAvgCpv').text(fmt(s.avg_cpv, 2) + ' BDT');
                        $('#kpiMpAvgCptv').text(fmt(s.avg_cptv, 2) + ' BDT');

                        allRows = res.rows || [];
                        applySearch();
                    },
                    error: function() {
                        $('#mpTableBody').html(
                            '<tr><td colspan="11" class="text-center text-danger py-24">Failed to load MR performance report.</td></tr>'
                        );
                    }
                });
            }

            $('#mpPeriod').on('change', function() {
                syncPeriodVisibility();
                loadMrPerf();
            });

            $('#mpYear, #mpUserFilter').on('change', loadMrPerf);

            $form.on('submit', function(e) {
                e.preventDefault();
                loadMrPerf();
            });

            $('#btnResetMp').on('click', function() {
                $('#mpPeriod').val('current_quarter').trigger('change.select2');
                $('#mpUserFilter').val(null).trigger('change.select2');
                $('#mpSearchInput').val('');
                syncPeriodVisibility();
                loadMrPerf();
            });

            $('#mpSearchInput').on('input', applySearch);

            $('#btnPrintMp').on('click', function() {
                const rowsToPrint = allRows.map((r, idx) => {
                    const name = r.employee_id ? `${r.mr_name} (${r.employee_id})` : r.mr_name;
                    return [
                        { text: idx + 1, align: 'center' },
                        { text: name, align: 'left', className: 'fw-bold' },
                        { text: fmt(r.school), align: 'center' },
                        { text: fmt(r.college), align: 'center' },
                        { text: fmt(r.coaching), align: 'center' },
                        { text: fmt(r.batch), align: 'center' },
                        { text: fmt(r.unique_teacher), align: 'center', className: 'fw-bold' },
                        { text: fmt(r.raw_teacher), align: 'center' },
                        { text: fmt(r.cpv, 2), align: 'right', className: 'fw-bold' },
                        { text: fmt(r.cptv, 2), align: 'right', className: 'fw-bold' },
                        { text: '', align: 'center' }
                    ];
                });

                window.ReportPrint.print({
                    title: 'MARKETING REPRESENTATIVES PERFORMANCE',
                    subtitle: currentLabel,
                    orientation: 'landscape',
                    columns: [
                        'SL', "MARKETING OFFICER'S NAME", 'School', 'College', 'Coaching', 'Batch',
                        'Teacher (Unique)', 'Raw Teacher', 'CPV', 'CPTV', 'Teachers Feedback'
                    ],
                    rows: rowsToPrint
                });
            });

            $('#btnExportMpCsv').on('click', function() {
                if (!allRows.length) return;
                const lines = [
                    '"MARKETING REPRESENTATIVES PERFORMANCE"',
                    `"${currentLabel}"`,
                    '',
                    ['SL', 'MR Name', 'ID', 'School', 'College', 'Coaching', 'Batch', 'Teacher (Unique)',
                        'Raw Teacher', 'CPV', 'CPTV', 'Teachers Feedback'
                    ].join(',')
                ];
                allRows.forEach((r, idx) => {
                    lines.push([
                        idx + 1,
                        `"${String(r.mr_name || '').replace(/"/g, '""')}"`,
                        `"${String(r.employee_id || '').replace(/"/g, '""')}"`,
                        r.school, r.college, r.coaching, r.batch,
                        r.unique_teacher, r.raw_teacher, r.cpv, r.cptv, ''
                    ].join(','));
                });

                const blob = new Blob([lines.join('\n')], {
                    type: 'text/csv;charset=utf-8;'
                });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `mr_performance_${currentLabel.toLowerCase().replace(/[^a-z0-9]+/g, '_')}.csv`;
                a.click();
                URL.revokeObjectURL(url);
            });

            syncPeriodVisibility();
            loadMrPerf();
        })();
    </script>
@endsection
