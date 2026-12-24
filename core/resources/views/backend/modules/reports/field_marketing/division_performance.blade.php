@extends('backend.layouts.master')

@section('meta')
    <title>Division-Wise Representatives Performance - Field Marketing | {{ config('app.name', 'Field Marketing') }}</title>
    <style>
        #divPerfForm .select2-container {
            width: 100% !important;
        }

        #divPerfForm .select2-container--default .select2-selection--single {
            height: 40px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            display: flex;
            align-items: center;
        }

        #divPerfForm .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px;
            padding-left: 12px;
            padding-right: 30px;
        }

        #divPerfForm .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 38px;
        }

        #divPerfForm .select2-container--default .select2-selection--single .select2-selection__clear {
            position: relative;
            z-index: 2;
            margin-right: 4px;
        }
    </style>
@endsection



@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-1">Division-Wise Representatives Performance</h6>
            <p class="text-sm text-secondary-light mb-0">
                Division-by-division Previous Quarter vs This Quarter comparison with Divisionally Progress %.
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
            <form id="divPerfForm" action="{{ route('report.field-marketing.division-performance.ajax') }}" method="POST"
                onsubmit="return false;">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label for="dpPeriod" class="form-label fw-medium mb-1">Quarter / Period</label>
                        <select id="dpPeriod" name="period" class="form-select">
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

                    <div class="col-xl-2 col-lg-2 col-md-6 d-none" id="dpYearWrap">
                        <label for="dpYear" class="form-label fw-medium mb-1">Year</label>
                        <select id="dpYear" name="year" class="form-select">
                            @foreach ($years as $yr)
                                <option value="{{ $yr }}" @selected((int) $yr === (int) $currentYear)>
                                    {{ $yr }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-none dp-custom-wrap">
                        <label for="dpStartDate" class="form-label fw-medium mb-1">Start Date</label>
                        <input type="date" id="dpStartDate" name="start_date" class="form-control"
                            value="{{ now()->firstOfQuarter()->toDateString() }}">
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-none dp-custom-wrap">
                        <label for="dpEndDate" class="form-label fw-medium mb-1">End Date</label>
                        <input type="date" id="dpEndDate" name="end_date" class="form-control"
                            value="{{ now()->lastOfQuarter()->toDateString() }}">
                    </div>

                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label for="dpDivision" class="form-label fw-medium mb-1">Division</label>
                        <select id="dpDivision" name="division_id" class="form-select" data-placeholder="All Divisions"
                            data-allow-clear="true">
                            <option value="">All Divisions</option>
                            @foreach ($divisions as $div)
                                <option value="{{ $div->id }}">{{ $div->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label for="dpUserFilter" class="form-label fw-medium mb-1">Representative</label>
                        <select id="dpUserFilter" name="user_id" class="form-select js-s2-ajax"
                            data-url="{{ route('marketing-representative.marketing-representatives.select2') }}"
                            data-placeholder="All Representatives" data-allow-clear="true">
                            <option value="">All Representatives</option>
                        </select>
                    </div>

                    <div class="col-xl-auto col-md-12 d-flex gap-2">
                        <button type="submit" id="btnApplyDp"
                            class="btn btn-primary px-16 py-9 d-inline-flex align-items-center gap-1">
                            <iconify-icon icon="solar:filter-outline" class="text-lg"></iconify-icon>
                            Apply
                        </button>
                        <button type="button" id="btnResetDp" class="btn btn-outline-secondary px-14 py-9">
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
                            <p class="fw-medium text-primary-light mb-1">Divisions</p>
                            <h5 class="mb-0 fw-bold" id="kpiDpDivisions">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-cyan rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:map-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Active divisions in report
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-2 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Representatives</p>
                            <h5 class="mb-0 fw-bold" id="kpiDpMrs">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-purple rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:users-group-rounded-outline"
                                class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Across selected divisions
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-3 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Previous Quarter Teachers</p>
                            <h5 class="mb-0 fw-bold" id="kpiDpPrevT">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-warning-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="mdi:account-tie-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0" id="kpiDpPrevLbl">Previous Quarter</p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-4 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">This Quarter Teachers</p>
                            <h5 class="mb-0 fw-bold text-success-main" id="kpiDpCurT">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-success-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:check-circle-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0" id="kpiDpCurLbl">This Quarter</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Top Toolbar --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-16 d-print-none">
        <span class="badge bg-primary-50 text-primary-600 px-12 py-6 radius-6 text-xs" id="dpPeriodBadge">
            Quarter Comparison
        </span>
        <div class="d-flex align-items-center gap-2">
            <button type="button" id="btnExportDpCsv"
                class="btn btn-outline-success btn-sm px-12 py-6 radius-8 d-inline-flex align-items-center gap-1">
                <iconify-icon icon="solar:file-download-outline" class="text-base"></iconify-icon>
                Export CSV
            </button>
            <button type="button" id="btnPrintDp"
                class="btn btn-outline-warning btn-sm px-12 py-6 radius-8 d-inline-flex align-items-center gap-1">
                <iconify-icon icon="solar:printer-outline" class="text-base"></iconify-icon>
                Print
            </button>
        </div>
    </div>

    {{-- Custom Printable Header (kept commented for separate download/print format)
    <div class="text-center mb-20">
        <h5 class="fw-bold mb-2">DIVISION-WISE REPRESENTATIVES PERFORMANCE</h5>
    </div>
    --}}

    <div id="dpSectionsContainer">
        <div class="card radius-12">
            <div class="card-body text-center text-muted py-24">Loading...</div>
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
                page-break-inside: avoid;
            }

            table th,
            table td {
                font-size: 10px !important;
                padding: 4px 5px !important;
            }
        }
    </style>
@endsection

@section('script')
    <script>
        (function() {
            window.S2 && window.S2.auto && window.S2.auto();
            if ($.fn.select2) {
                $('#dpPeriod').select2({
                    width: '100%'
                });
                $('#dpDivision').select2({
                    placeholder: 'All Divisions',
                    allowClear: true,
                    width: '100%'
                });
            }

            const $form = $('#divPerfForm');
            let currentSections = [];
            let curLabel = 'THIS QUARTER';
            let prevLabel = 'PREVIOUS QUARTER';

            function syncPeriodVisibility() {
                const p = $('#dpPeriod').val();
                const showYear = ['q1', 'q2', 'q3', 'q4', 'all_quarters'].includes(p);
                const showCustom = p === 'custom';
                $('#dpYearWrap').toggleClass('d-none', !showYear);
                $('.dp-custom-wrap').toggleClass('d-none', !showCustom);
            }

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

            function renderProgress(p) {
                if (!p) return '<span class="text-muted">0%</span>';
                if (p.direction === 'up') {
                    return `<span class="fw-bold text-success-main">&#9650; ${p.pct}%</span>`;
                }
                if (p.direction === 'down') {
                    return `<span class="fw-bold text-danger-main">&#9660; ${p.pct}%</span>`;
                }
                return '<span class="text-muted">0%</span>';
            }

            function renderSections() {
                if (!currentSections.length) {
                    $('#dpSectionsContainer').html(
                        '<div class="card radius-12"><div class="card-body text-center text-muted py-24">No divisions or representatives found.</div></div>'
                    );
                    return;
                }

                const html = currentSections.map(sec => {
                    const bodyRows = sec.rows.map(r => {
                        const emp = r.employee_id ? ` (${esc(r.employee_id)})` : '';
                        return `
                            <tr>
                                <td class="text-center">${fmt(r.prev.school_college)}</td>
                                <td class="text-center">${fmt(r.prev.coaching_batch)}</td>
                                <td class="text-center">${fmt(r.prev.teacher)}</td>
                                <td class="text-center">${fmt(r.prev.cpv, 2)}</td>
                                <td class="text-center">${fmt(r.prev.cptv, 2)}</td>
                                <td class="text-center fw-semibold text-dark bg-neutral-50">${esc(r.mr_name)}${emp}</td>
                                <td class="text-center">${fmt(r.cur.school_college)}</td>
                                <td class="text-center">${fmt(r.cur.coaching_batch)}</td>
                                <td class="text-center">${fmt(r.cur.teacher)}</td>
                                <td class="text-center">${fmt(r.cur.cpv, 2)}</td>
                                <td class="text-center">${fmt(r.cur.cptv, 2)}</td>
                            </tr>
                        `;
                    }).join('');

                    return `
                        <div class="card radius-12 mb-24">
                            <div class="card-header d-flex align-items-center justify-content-between">
                                <h6 class="card-title mb-0 fw-bold text-dark">${esc(sec.division_name)}</h6>
                                <span class="badge bg-neutral-100 text-dark text-xs">${sec.rows.length} MRs</span>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table bordered-table mb-0 align-middle">
                                        <thead>
                                            <tr>
                                                <th colspan="5" class="text-center bg-neutral-100">PREVIOUS QUARTER (${esc(prevLabel)})</th>
                                                <th class="text-center bg-neutral-200">PARTICULARS</th>
                                                <th colspan="5" class="text-center bg-neutral-100">THIS QUARTER (${esc(curLabel)})</th>
                                            </tr>
                                            <tr>
                                                <th class="text-center">School-College</th>
                                                <th class="text-center">Coaching-Batch</th>
                                                <th class="text-center">Teacher</th>
                                                <th class="text-center">CPV</th>
                                                <th class="text-center">CPTV</th>
                                                <th class="text-center">Marketing Officer's Name</th>
                                                <th class="text-center">School-College</th>
                                                <th class="text-center">Coaching-Batch</th>
                                                <th class="text-center">Teacher</th>
                                                <th class="text-center">CPV</th>
                                                <th class="text-center">CPTV</th>
                                            </tr>
                                        </thead>
                                        <tbody>${bodyRows}</tbody>
                                        <tfoot class="fw-bold">
                                            <tr class="table-light">
                                                <td class="text-center">${fmt(sec.prev_totals.school_college)}</td>
                                                <td class="text-center">${fmt(sec.prev_totals.coaching_batch)}</td>
                                                <td class="text-center">${fmt(sec.prev_totals.teacher)}</td>
                                                <td colspan="3" class="text-center">Total</td>
                                                <td class="text-center">${fmt(sec.cur_totals.school_college)}</td>
                                                <td class="text-center">${fmt(sec.cur_totals.coaching_batch)}</td>
                                                <td class="text-center">${fmt(sec.cur_totals.teacher)}</td>
                                                <td colspan="2"></td>
                                            </tr>
                                            <tr>
                                                <td colspan="6" class="text-center">DIVISIONALLY PROGRESS</td>
                                                <td class="text-center">${renderProgress(sec.progress?.school_college)}</td>
                                                <td class="text-center">${renderProgress(sec.progress?.coaching_batch)}</td>
                                                <td class="text-center">${renderProgress(sec.progress?.teacher)}</td>
                                                <td colspan="2"></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');

                $('#dpSectionsContainer').html(html);
            }

            function loadDivisionPerf() {
                $.ajax({
                    url: $form.attr('action'),
                    type: 'POST',
                    data: $form.serialize(),
                    success: function(res) {
                        curLabel = res.current_label || 'THIS QUARTER';
                        prevLabel = res.previous_label || 'PREVIOUS QUARTER';
                        $('#dpPeriodBadge').text(`${prevLabel} vs ${curLabel}`);

                        const s = res.summary || {};
                        $('#kpiDpDivisions').text(fmt(s.total_divisions));
                        $('#kpiDpMrs').text(fmt(s.total_mrs));
                        $('#kpiDpPrevT').text(fmt(s.prev_teachers));
                        $('#kpiDpCurT').text(fmt(s.cur_teachers));
                        $('#kpiDpPrevLbl').text(prevLabel);
                        $('#kpiDpCurLbl').text(curLabel);

                        currentSections = res.divisions || [];
                        renderSections();
                    },
                    error: function() {
                        $('#dpSectionsContainer').html(
                            '<div class="card radius-12"><div class="card-body text-center text-danger py-24">Failed to load division-wise report.</div></div>'
                        );
                    }
                });
            }

            $form.on('submit', function(e) {
                e.preventDefault();
                loadDivisionPerf();
            });

            $('#dpPeriod').on('change', function() {
                syncPeriodVisibility();
                loadDivisionPerf();
            });

            $('#dpYear, #dpDivision, #dpUserFilter').on('change', loadDivisionPerf);

            $('#btnResetDp').on('click', function() {
                $('#dpPeriod').val('current_quarter').trigger('change.select2');
                $('#dpDivision').val('').trigger('change.select2');
                $('#dpUserFilter').val(null).trigger('change.select2');
                syncPeriodVisibility();
                loadDivisionPerf();
            });

            $('#btnPrintDp').on('click', function() {
                const sections = currentSections.map(sec => {
                    const progHtml = p => {
                        if (!p) return '0%';
                        if (p.direction === 'up') return `<span class="rp-up">&#9650; ${p.pct}%</span>`;
                        if (p.direction === 'down') return `<span class="rp-down">&#9660; ${p.pct}%</span>`;
                        return '0%';
                    };

                    return {
                        sectionTitle: sec.division_name,
                        headerRows: [
                            [
                                { text: `PREVIOUS QUARTER (${prevLabel})`, colspan: 5 },
                                { text: 'PARTICULARS' },
                                { text: `THIS QUARTER (${curLabel})`, colspan: 5 }
                            ],
                            [
                                'School-College', 'Coaching-Batch', 'Teacher', 'CPV', 'CPTV',
                                "Marketing Officer's Name",
                                'School-College', 'Coaching-Batch', 'Teacher', 'CPV', 'CPTV'
                            ]
                        ],
                        rows: sec.rows.map(r => {
                            const name = r.employee_id ? `${r.mr_name} (${r.employee_id})` : r.mr_name;
                            return [
                                { text: fmt(r.prev.school_college), align: 'center' },
                                { text: fmt(r.prev.coaching_batch), align: 'center' },
                                { text: fmt(r.prev.teacher), align: 'center' },
                                { text: fmt(r.prev.cpv, 2), align: 'center' },
                                { text: fmt(r.prev.cptv, 2), align: 'center' },
                                { text: name, align: 'center', className: 'fw-bold' },
                                { text: fmt(r.cur.school_college), align: 'center' },
                                { text: fmt(r.cur.coaching_batch), align: 'center' },
                                { text: fmt(r.cur.teacher), align: 'center' },
                                { text: fmt(r.cur.cpv, 2), align: 'center' },
                                { text: fmt(r.cur.cptv, 2), align: 'center' }
                            ];
                        }),
                        footerRows: [
                            [
                                { text: fmt(sec.prev_totals.school_college), align: 'center' },
                                { text: fmt(sec.prev_totals.coaching_batch), align: 'center' },
                                { text: fmt(sec.prev_totals.teacher), align: 'center' },
                                { text: 'Total', colspan: 3, align: 'center' },
                                { text: fmt(sec.cur_totals.school_college), align: 'center' },
                                { text: fmt(sec.cur_totals.coaching_batch), align: 'center' },
                                { text: fmt(sec.cur_totals.teacher), align: 'center' },
                                { text: '', colspan: 2 }
                            ],
                            {
                                className: 'rp-progress-row',
                                cells: [
                                    { text: 'DIVISIONALLY PROGRESS', colspan: 6, align: 'center' },
                                    { html: progHtml(sec.progress?.school_college), align: 'center' },
                                    { html: progHtml(sec.progress?.coaching_batch), align: 'center' },
                                    { html: progHtml(sec.progress?.teacher), align: 'center' },
                                    { text: '', colspan: 2 }
                                ]
                            }
                        ]
                    };
                });

                window.ReportPrint.print({
                    title: 'DIVISION-WISE REPRESENTATIVES PERFORMANCE',
                    subtitle: `${prevLabel} vs ${curLabel}`,
                    orientation: 'landscape',
                    sections: sections,
                    note: "NOTE: ALL DATA IN THIS QUARTER ARE UNIQUE. ON THE OTHER HAND, PREVIOUS QUARTER'S DATA WERE REPEATED / DUPLICATED."
                });
            });

            $('#btnExportDpCsv').on('click', function() {
                if (!currentSections.length) return;
                const lines = [
                    '"DIVISION-WISE REPRESENTATIVES PERFORMANCE"',
                    `"${prevLabel} vs ${curLabel}"`,
                    ''
                ];
                currentSections.forEach(sec => {
                    lines.push(`"${sec.division_name}"`);
                    lines.push([
                        'Prev School-College', 'Prev Coaching-Batch', 'Prev Teacher',
                        'Prev CPV', 'Prev CPTV',
                        "Marketing Officer's Name",
                        'Cur School-College', 'Cur Coaching-Batch', 'Cur Teacher', 'Cur CPV',
                        'Cur CPTV'
                    ].join(','));

                    sec.rows.forEach(r => {
                        const name =
                            `${r.mr_name}${r.employee_id ? ' (' + r.employee_id + ')' : ''}`;
                        lines.push([
                            r.prev.school_college, r.prev.coaching_batch, r.prev
                            .teacher, r.prev.cpv, r.prev.cptv,
                            `"${name.replace(/"/g, '""')}"`,
                            r.cur.school_college, r.cur.coaching_batch, r.cur.teacher, r
                            .cur.cpv, r.cur.cptv
                        ].join(','));
                    });

                    lines.push([
                        sec.prev_totals.school_college, sec.prev_totals.coaching_batch, sec
                        .prev_totals.teacher,
                        '', '', 'Total',
                        sec.cur_totals.school_college, sec.cur_totals.coaching_batch, sec
                        .cur_totals.teacher, '', ''
                    ].join(','));
                    lines.push('');
                });

                const blob = new Blob([lines.join('\n')], {
                    type: 'text/csv;charset=utf-8;'
                });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download =
                    `division_wise_performance_${curLabel.toLowerCase().replace(/[^a-z0-9]+/g, '_')}.csv`;
                a.click();
                URL.revokeObjectURL(url);
            });

            syncPeriodVisibility();
            loadDivisionPerf();
        })();
    </script>
@endsection
