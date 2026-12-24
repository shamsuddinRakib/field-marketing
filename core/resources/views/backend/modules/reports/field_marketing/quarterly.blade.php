@extends('backend.layouts.master')

@section('meta')
    <title>Quarterly Team Performance - Field Marketing | {{ config('app.name', 'Field Marketing') }}</title>
    <style>
        #quarterlyReportForm .select2-container {
            width: 100% !important;
        }

        #quarterlyReportForm .select2-container--default .select2-selection--single {
            height: 40px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            display: flex;
            align-items: center;
        }

        #quarterlyReportForm .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px;
            padding-left: 12px;
            padding-right: 30px;
        }

        #quarterlyReportForm .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 38px;
        }

        #quarterlyReportForm .select2-container--default .select2-selection--single .select2-selection__clear {
            position: relative;
            z-index: 2;
            margin-right: 4px;
        }
    </style>
@endsection



@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-1">Quarterly Team Performance</h6>
            <p class="text-sm text-secondary-light mb-0">
                Present Quarter vs Previous Quarter unique counts (excluding Library), CPV &amp; CPTV comparison.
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
            <form id="quarterlyReportForm" action="{{ route('report.field-marketing.quarterly.ajax') }}" method="POST"
                onsubmit="return false;">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label for="qPeriod" class="form-label fw-medium mb-1">Quarter / Period</label>
                        <select id="qPeriod" name="period" class="form-select">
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

                    <div class="col-xl-2 col-lg-2 col-md-6 d-none" id="qYearWrap">
                        <label for="qYear" class="form-label fw-medium mb-1">Year</label>
                        <select id="qYear" name="year" class="form-select">
                            @foreach ($years as $yr)
                                <option value="{{ $yr }}" {{ $yr === $currentYear ? 'selected' : '' }}>
                                    {{ $yr }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-none q-custom-wrap">
                        <label for="qStartDate" class="form-label fw-medium mb-1">Start Date</label>
                        <input type="date" id="qStartDate" name="start_date" class="form-control"
                            value="{{ now()->firstOfQuarter()->toDateString() }}">
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-none q-custom-wrap">
                        <label for="qEndDate" class="form-label fw-medium mb-1">End Date</label>
                        <input type="date" id="qEndDate" name="end_date" class="form-control"
                            value="{{ now()->lastOfQuarter()->toDateString() }}">
                    </div>

                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label for="qUserFilter" class="form-label fw-medium mb-1">Representative</label>
                        <select id="qUserFilter" name="user_id" class="form-select js-s2-ajax"
                            data-url="{{ route('marketing-representative.marketing-representatives.select2') }}"
                            data-placeholder="All Representatives" data-allow-clear="true">
                            <option value="">All Representatives</option>
                        </select>
                    </div>

                    <div class="col-xl-auto col-md-12 d-flex gap-2">
                        <button type="submit" id="btnApplyQuarterly"
                            class="btn btn-primary px-16 py-9 d-inline-flex align-items-center gap-1">
                            <iconify-icon icon="solar:filter-outline" class="text-lg"></iconify-icon>
                            Apply
                        </button>
                        <button type="button" id="btnResetQuarterly" class="btn btn-outline-secondary px-14 py-9">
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
                            <h5 class="mb-0 fw-bold" id="kpiInstTotal">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-cyan rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:buildings-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        School-College + Coaching-Batch
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-2 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Unique Teachers</p>
                            <h5 class="mb-0 fw-bold" id="kpiUniqueTeachers">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-purple rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="mdi:account-tie-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Present Quarter unique teachers
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-3 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Cost Per Visit (CPV)</p>
                            <h5 class="mb-0 fw-bold" id="kpiCpv">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-warning-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:chart-2-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Posted Expense ÷ Unique Teachers
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-4 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Cost Per Teacher's Visit</p>
                            <h5 class="mb-0 fw-bold text-success-main" id="kpiCptv">0</h5>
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

    {{-- Comparison Table Card --}}
    <div class="card radius-12">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h6 class="card-title mb-0 fw-semibold">Quarterly Team Performance</h6>
                <span class="badge bg-primary-50 text-primary-600 px-10 py-4 radius-6 text-xs"
                    id="quarterlyPeriodBadge">Quarter Comparison</span>
            </div>

            <div class="d-flex align-items-center gap-2 d-print-none flex-wrap">
                <button type="button" id="btnExportQuarterlyCsv"
                    class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="mdi:file-excel-outline" class="text-lg"></iconify-icon>
                    Export CSV
                </button>
                <button type="button" id="btnPrintQuarterly"
                    class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="solar:printer-outline" class="text-lg"></iconify-icon>
                    Print
                </button>
            </div>
        </div>

        <div class="card-body">
            {{-- Custom Printable Header (kept commented for separate download/print format)
            <div class="text-center mb-20">
                <h5 class="fw-bold mb-2">QUARTERLY TEAM PERFORMANCE</h5>
                <div class="text-secondary fw-medium" id="quarterlyPrintSubtitle">QUARTER</div>
            </div>
            --}}

            <div class="table-responsive">
                <table class="table bordered-table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>PARTICULARS</th>
                            <th class="text-center" id="thCurrentQuarter">THIS QUARTER</th>
                            <th class="text-center" id="thPreviousQuarter">PREVIOUS QUARTER</th>
                            <th class="text-center">INCREASED / DECREASED</th>
                        </tr>
                    </thead>
                    <tbody id="quarterlyReportBody">
                        <tr>
                            <td colspan="4" class="text-center text-muted py-24">Loading...</td>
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
        }
    </style>
@endsection

@section('script')
    <script>
        (function() {
            window.S2 && window.S2.auto && window.S2.auto();
            if ($.fn.select2) {
                $('#qPeriod').select2({
                    width: '100%'
                });
            }

            const $form = $('#quarterlyReportForm');
            let currentRows = [];
            let curLabel = 'THIS QUARTER';
            let prevLabel = 'PREVIOUS QUARTER';

            function syncPeriodVisibility() {
                const p = $('#qPeriod').val();
                const showYear = ['q1', 'q2', 'q3', 'q4', 'all_quarters'].includes(p);
                const showCustom = p === 'custom';
                $('#qYearWrap').toggleClass('d-none', !showYear);
                $('.q-custom-wrap').toggleClass('d-none', !showCustom);
            }

            function fmt(v, isCurrency) {
                return Number(v || 0).toLocaleString(undefined, {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: isCurrency ? 2 : 0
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

            function renderChange(row) {
                const pct = Number(row.pct_change || 0).toFixed(2);
                if (row.direction === 'up') {
                    return `<span class="fw-semibold text-success-main">&#9650; ${Math.abs(pct)} %</span>`;
                }
                if (row.direction === 'down') {
                    return `<span class="fw-semibold text-danger-main">&#9660; ${Math.abs(pct)} %</span>`;
                }
                return `<span class="text-muted">0.00 %</span>`;
            }

            function loadQuarterlyReport() {
                $.ajax({
                    url: $form.attr('action'),
                    type: 'POST',
                    data: $form.serialize(),
                    success: function(res) {
                        curLabel = res.current_label || 'THIS QUARTER';
                        prevLabel = res.previous_label || 'PREVIOUS QUARTER';
                        $('#quarterlyPeriodBadge').text(`${curLabel} vs ${prevLabel}`);
                        $('#thCurrentQuarter').html(
                            `THIS QUARTER<div class="text-xs fw-normal text-muted">${esc(curLabel)}</div>`
                        );
                        $('#thPreviousQuarter').html(
                            `PREVIOUS QUARTER<div class="text-xs fw-normal text-muted">${esc(prevLabel)}</div>`
                        );

                        const cm = res.current_metrics || {};
                        $('#kpiInstTotal').text(fmt((cm.school_college || 0) + (cm.coaching_batch || 0),
                            false));
                        $('#kpiUniqueTeachers').text(fmt(cm.teachers || 0, false));
                        $('#kpiCpv').text(fmt(cm.cpv || 0, true));
                        $('#kpiCptv').text(fmt(cm.cptv || 0, true));

                        currentRows = res.rows || [];
                        const html = currentRows.map(r => `
                            <tr>
                                <td class="fw-semibold text-dark">${esc(r.particular)}</td>
                                <td class="text-center fw-semibold">${fmt(r.current, r.is_currency)}</td>
                                <td class="text-center">${fmt(r.previous, r.is_currency)}</td>
                                <td class="text-center">${renderChange(r)}</td>
                            </tr>
                        `).join('');
                        $('#quarterlyReportBody').html(html);
                    },
                    error: function() {
                        $('#quarterlyReportBody').html(
                            '<tr><td colspan="4" class="text-center text-danger py-24">Failed to load quarterly report.</td></tr>'
                        );
                    }
                });
            }

            $form.on('submit', function(e) {
                e.preventDefault();
                loadQuarterlyReport();
            });

            $('#qPeriod').on('change', function() {
                syncPeriodVisibility();
                loadQuarterlyReport();
            });

            $('#qYear, #qUserFilter').on('change', function() {
                loadQuarterlyReport();
            });

            $('#btnResetQuarterly').on('click', function() {
                $('#qPeriod').val('current_quarter').trigger('change.select2');
                $('#qUserFilter').val(null).trigger('change.select2');
                syncPeriodVisibility();
                loadQuarterlyReport();
            });

            $('#btnPrintQuarterly').on('click', function() {
                const rowsToPrint = currentRows.map(r => {
                    const pct = Number(r.pct_change || 0).toFixed(2);
                    const chgHtml = r.direction === 'up' ?
                        `<span class="rp-up">&#9650; ${Math.abs(pct)} %</span>` :
                        (r.direction === 'down' ?
                            `<span class="rp-down">&#9660; ${Math.abs(pct)} %</span>` :
                            '0.00 %');
                    return [{
                            text: r.particular,
                            align: 'left',
                            className: 'fw-bold'
                        },
                        {
                            text: fmt(r.current, r.is_currency),
                            align: 'center',
                            className: 'fw-bold'
                        },
                        {
                            text: fmt(r.previous, r.is_currency),
                            align: 'center'
                        },
                        {
                            html: chgHtml,
                            align: 'center'
                        }
                    ];
                });

                window.ReportPrint.print({
                    title: 'QUARTERLY TEAM PERFORMANCE',
                    subtitle: `${curLabel} vs ${prevLabel}`,
                    orientation: 'portrait',
                    columns: [
                        'PARTICULARS',
                        `THIS QUARTER (${curLabel})`,
                        `PREVIOUS QUARTER (${prevLabel})`,
                        'INCREASED / DECREASED'
                    ],
                    rows: rowsToPrint,
                    note: "NOTE: This is computer-generated data. Current quarter records are unique, while previous quarter records may contain repetitions or duplicates."

                });
            });

            $('#btnExportQuarterlyCsv').on('click', function() {
                if (!currentRows.length) return;
                const lines = [
                    '"QUARTERLY TEAM PERFORMANCE"',
                    `"${curLabel} vs ${prevLabel}"`,
                    '',
                    ['PARTICULARS', `THIS QUARTER (${curLabel})`, `PREVIOUS QUARTER (${prevLabel})`,
                        'INCREASED / DECREASED (%)'
                    ].join(',')
                ];
                currentRows.forEach(r => {
                    const sign = r.direction === 'up' ? '+' : (r.direction === 'down' ? '-' : '');
                    lines.push([
                        `"${r.particular}"`,
                        r.current,
                        r.previous,
                        `${sign}${Math.abs(r.pct_change).toFixed(2)}%`
                    ].join(','));
                });

                const blob = new Blob([lines.join('\n')], {
                    type: 'text/csv;charset=utf-8;'
                });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download =
                    `quarterly_team_performance_${curLabel.toLowerCase().replace(/[^a-z0-9]+/g, '_')}.csv`;
                a.click();
                URL.revokeObjectURL(url);
            });

            syncPeriodVisibility();
            loadQuarterlyReport();
        })();
    </script>
@endsection
