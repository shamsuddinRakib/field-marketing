@extends('backend.layouts.master')

@section('meta')
    <title>Specimen Visit Quarter Report | {{ config('app.name', 'Field Marketing') }}</title>
    <style>
        #visitReportFilterForm .select2-container {
            width: 100% !important;
        }

        #visitReportFilterForm .select2-container--default .select2-selection--single {
            height: 40px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            display: flex;
            align-items: center;
        }

        #visitReportFilterForm .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px;
            padding-left: 12px;
            padding-right: 30px;
        }

        #visitReportFilterForm .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 38px;
        }

        #visitReportFilterForm .select2-container--default .select2-selection--single .select2-selection__clear {
            position: relative;
            z-index: 2;
            margin-right: 4px;
        }
    </style>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-1">Specimen Visit Report (Quarter-Based Unique Count)</h6>
            <p class="text-sm text-secondary-light mb-0">
                1 unique count per Teacher or Library within each 3-month calendar quarter (Q1–Q4) based on specimen
                assignments; resets automatically next quarter.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2 d-print-none">
            <a href="{{ route('assign-specimen.index') }}"
                class="btn btn-outline-secondary btn-sm px-12 py-8 radius-8 d-inline-flex align-items-center gap-1">
                <iconify-icon icon="solar:arrow-left-outline" class="text-lg"></iconify-icon>
                Back to Assign Specimen
            </a>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="card mb-24 d-print-none">
        <div class="card-body">
            <form id="visitReportFilterForm" onsubmit="return false;">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label class="form-label fw-medium mb-1">Quarter / Period</label>
                        <select id="filterPeriod" name="period" class="form-select">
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

                    <div class="col-xl-2 col-lg-2 col-md-6 d-none" id="yearFilterWrap">
                        <label class="form-label fw-medium mb-1">Year</label>
                        <select id="filterYear" name="year" class="form-select">
                            @foreach ($years as $yr)
                                <option value="{{ $yr }}" @selected((int) $yr === (int) $currentYear)>{{ $yr }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-none custom-date-wrap">
                        <label class="form-label fw-medium mb-1">Start Date</label>
                        <input type="date" id="filterStartDate" name="start_date" class="form-control"
                            value="{{ now()->firstOfQuarter()->toDateString() }}">
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-none custom-date-wrap">
                        <label class="form-label fw-medium mb-1">End Date</label>
                        <input type="date" id="filterEndDate" name="end_date" class="form-control"
                            value="{{ now()->lastOfQuarter()->toDateString() }}">
                    </div>

                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label class="form-label fw-medium mb-1">Representative</label>
                        <select id="filterUserId" name="user_id" class="form-select js-s2-ajax"
                            data-url="{{ route('marketing-representative.marketing-representatives.select2') }}"
                            placeholder="All Representatives"
                            data-placeholder="All Representatives" data-allow-clear="true">
                            <option value="">All Representatives</option>
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-4">
                        <label class="form-label fw-medium mb-1">Target Type</label>
                        <select id="filterType" name="type" class="form-select">
                            <option value="all" selected>All (Teacher &amp; Library)</option>
                            <option value="teacher">Teacher Only</option>
                            <option value="library">Library Only</option>
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-4">
                        <label class="form-label fw-medium mb-1">Visit Mode</label>
                        <select id="filterVisitType" name="visit_type" class="form-select">
                            <option value="all" selected>All Visits</option>
                            <option value="specimen">With Specimen Product</option>
                            <option value="visit_only">Visit Only (No Product)</option>
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-4 d-none">
                        <label class="form-label fw-medium mb-1">Status</label>
                        <select id="filterStatus" name="status" class="form-select">
                            <option value="approved" selected>Approved Only</option>
                        </select>
                    </div>

                    <div class="col-xl-auto col-md-4 d-flex gap-2">
                        <button type="button" id="btnApplyFilter"
                            class="btn btn-primary px-16 py-9 d-inline-flex align-items-center gap-1">
                            <iconify-icon icon="solar:filter-outline" class="text-lg"></iconify-icon>
                            Apply
                        </button>
                        <button type="button" id="btnResetFilter" class="btn btn-outline-secondary px-14 py-9">
                            Reset
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Summary KPI Cards --}}
    <div class="row g-3 mb-24">
        <div class="col-xl col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-1 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Unique Teacher Visits</p>
                            <h5 class="mb-0 fw-bold" id="kpiUniqueTeachers">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-cyan rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="mdi:account-tie-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Unique teachers counted per quarter
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-2 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Unique Library Visits</p>
                            <h5 class="mb-0 fw-bold" id="kpiUniqueLibraries">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-purple rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="mdi:library-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Unique libraries counted per quarter
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-4 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Total Unique Visits</p>
                            <h5 class="mb-0 fw-bold text-success-main" id="kpiTotalUnique">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-success-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:check-circle-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Combined Teacher + Library unique score
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-3 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Total Actual Visits (Raw)</p>
                            <h5 class="mb-0 fw-bold" id="kpiTotalRaw">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-info rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:clipboard-list-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Across <span id="kpiTotalMrs">0</span> MRs (<span id="kpiSpecimenRaw">0</span> Prod / <span id="kpiVisitOnlyRaw">0</span> Visit Only)
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl col-md-6 col-sm-12">
            <div class="card shadow-none border bg-gradient-start-5 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Specimen Books Given</p>
                            <h5 class="mb-0 fw-bold text-primary-main" id="kpiTotalBooks">0</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-primary-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:book-bookmark-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Total distributed specimen copies
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Report Table Card --}}
    <div class="card basic-data-table">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <h5 class="card-title mb-0">Representative Visit Summary</h5>
                <span id="activePeriodBadge"
                    class="badge bg-primary-50 text-primary-600 fw-semibold px-12 py-6 radius-4">Loading...</span>
                <span id="activeDateSpan" class="text-xs text-secondary-light"></span>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2 d-print-none">
                <input type="text" id="reportSearchInput" class="form-control form-control-sm" style="width: 210px;"
                    placeholder="Search MR or ID...">
                <button type="button" id="btnExportCsv"
                    class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="mdi:file-excel-outline" class="text-lg"></iconify-icon>
                    Export CSV
                </button>
                <button type="button" id="btnPrintReport"
                    class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="solar:printer-outline" class="text-lg"></iconify-icon>
                    Print
                </button>
            </div>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table bordered-table mb-0 align-middle" id="visitReportTable">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th>Marketing Representative</th>
                            <th class="text-center">Unique Teacher Visits</th>
                            <th class="text-center">Unique Library Visits</th>
                            <th class="text-center">Total Unique Visits</th>
                            <th class="text-center">Total Actual Visits (Raw)</th>
                            <th class="text-end d-print-none" style="width: 150px;">Details</th>
                        </tr>
                    </thead>
                    <tbody id="reportTableBody">
                        <tr>
                            <td colspan="7" class="text-center py-4 text-secondary-light">Loading report data...</td>
                        </tr>
                    </tbody>
                    <tfoot class="table-light d-none" id="reportTableFoot">
                        <tr class="fw-bold">
                            <td colspan="2" class="text-end">Total (<span id="footMrCount">0</span> MRs):</td>
                            <td class="text-center" id="footUniqueTeachers">0</td>
                            <td class="text-center" id="footUniqueLibraries">0</td>
                            <td class="text-center text-success-main" id="footTotalUnique">0</td>
                            <td class="text-center" id="footTotalRaw">0</td>
                            <td class="d-print-none"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        $(function() {
            const $filterForm = $('#visitReportFilterForm');
            const $periodSelect = $('#filterPeriod');
            const $yearWrap = $('#yearFilterWrap');
            const $customWraps = $('.custom-date-wrap');
            const $table = $('#visitReportTable');
            const $tbody = $('#reportTableBody');
            const $tfoot = $('#reportTableFoot');
            const $searchInput = $('#reportSearchInput');
            let currentRows = [];
            let currentFilters = {};

            // Toggle custom date & year selector inputs
            function syncPeriodVisibility() {
                const val = $periodSelect.val();
                if (val === 'custom') {
                    $customWraps.removeClass('d-none');
                    $yearWrap.addClass('d-none');
                } else if (['q1', 'q2', 'q3', 'q4', 'all_quarters'].includes(val)) {
                    $customWraps.addClass('d-none');
                    $yearWrap.removeClass('d-none');
                } else {
                    $customWraps.addClass('d-none');
                    $yearWrap.addClass('d-none');
                }
            }
            $periodSelect.on('change', syncPeriodVisibility);
            syncPeriodVisibility();

            // Load Report Data via AJAX
            function loadReportData() {
                $tbody.html(
                    '<tr><td colspan="7" class="text-center py-4 text-secondary-light"><div class="spinner-border spinner-border-sm text-primary me-2"></div>Calculating quarterly visits...</td></tr>'
                );
                $tfoot.addClass('d-none');

                const data = $filterForm.serialize();

                $.ajax({
                    url: "{{ route('report.specimen-visits.list') }}",
                    type: 'POST',
                    data: data,
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    success: function(res) {
                        if (!res || !res.ok) {
                            $tbody.html(
                                '<tr><td colspan="7" class="text-center py-4 text-danger">Failed to load report data.</td></tr>'
                            );
                            $tfoot.addClass('d-none');
                            return;
                        }

                        currentRows = res.rows || [];
                        currentFilters = res.filters || {};

                        // Update Summary KPI Cards
                        $('#kpiUniqueTeachers').text(Number(res.summary.unique_teacher_visits || 0)
                            .toLocaleString());
                        $('#kpiUniqueLibraries').text(Number(res.summary.unique_library_visits || 0)
                            .toLocaleString());
                        $('#kpiTotalUnique').text(Number(res.summary.total_unique_visits || 0)
                            .toLocaleString());
                        $('#kpiTotalRaw').text(Number(res.summary.total_raw_visits || 0)
                            .toLocaleString());
                        $('#kpiTotalBooks').text(Number(res.summary.total_books_given || 0)
                            .toLocaleString());
                        $('#kpiTotalMrs').text(Number(res.summary.total_mrs || 0).toLocaleString());
                        $('#kpiSpecimenRaw').text(Number(res.summary.total_specimen_raw || 0).toLocaleString());
                        $('#kpiVisitOnlyRaw').text(Number(res.summary.total_visit_only_raw || 0).toLocaleString());

                        // Header badges
                        $('#activePeriodBadge').text(res.filters.period_label || 'Report');
                        $('#activeDateSpan').text('(' + res.filters.start_date + ' to ' + res.filters
                            .end_date + ')');

                        renderTableRows(currentRows);
                    },
                    error: function() {
                        $tbody.html(
                            '<tr><td colspan="7" class="text-center py-4 text-danger">An error occurred while loading the report.</td></tr>'
                        );
                        $tfoot.addClass('d-none');
                    }
                });
            }

            // Render table rows with optional search filter
            function renderTableRows(rows) {
                const search = ($searchInput.val() || '').trim().toLowerCase();
                const filtered = rows.filter(function(r) {
                    if (!search) return true;
                    return (r.mr_name && r.mr_name.toLowerCase().includes(search)) ||
                        (r.employee_id && String(r.employee_id).toLowerCase().includes(search)) ||
                        (r.mr_phone && String(r.mr_phone).toLowerCase().includes(search));
                });

                if (filtered.length === 0) {
                    $tbody.html(
                        '<tr><td colspan="7" class="text-center py-4 text-secondary-light">No records found matching criteria.</td></tr>'
                    );
                    $tfoot.addClass('d-none');
                    return;
                }

                let html = '';
                let sumTeachers = 0;
                let sumLibraries = 0;
                let sumUnique = 0;
                let sumRaw = 0;

                filtered.forEach(function(r, idx) {
                    sumTeachers += Number(r.unique_teacher_visits || 0);
                    sumLibraries += Number(r.unique_library_visits || 0);
                    sumUnique += Number(r.total_unique_visits || 0);
                    sumRaw += Number(r.total_raw_visits || 0);

                    const empBadge = r.employee_id && r.employee_id !== '—'
                        ? `<span class="badge bg-neutral-200 text-neutral-700 ms-1 fw-medium">${escapeHtml(r.employee_id)}</span>`
                        : '';
                    const phoneSub = r.mr_phone && r.mr_phone !== '—'
                        ? `<div class="text-xs text-secondary-light">${escapeHtml(r.mr_phone)}</div>`
                        : '';

                    html += `
                        <tr>
                            <td>${idx + 1}</td>
                            <td>
                                <a href="javascript:void(0)"
                                   class="fw-semibold text-primary-light hover-text-primary AjaxModal"
                                   data-ajax-modal="${escapeHtml(r.details_url)}"
                                   data-size="xl">
                                    ${escapeHtml(r.mr_name)}
                                </a>${empBadge}
                                ${phoneSub}
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info-focus text-info-main px-12 py-6 radius-4 fw-semibold">${r.unique_teacher_visits}</span>
                                <div class="text-xs text-secondary-light mt-1">Raw: ${r.raw_teacher_visits}</div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-lilac-100 text-lilac-600 px-12 py-6 radius-4 fw-semibold">${r.unique_library_visits}</span>
                                <div class="text-xs text-secondary-light mt-1">Raw: ${r.raw_library_visits}</div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-success-focus text-success-main px-14 py-6 radius-4 fw-bold text-sm">${r.total_unique_visits}</span>
                            </td>
                            <td class="text-center">
                                <span class="fw-semibold">${r.total_raw_visits}</span>
                                <div class="text-xs text-secondary-light mt-1">Prod: ${r.specimen_raw_visits || 0} | Visit: ${r.visit_only_raw_visits || 0}</div>
                            </td>
                            <td class="text-end d-print-none">
                                <a href="#"
                                    class="btn btn-sm btn-outline-primary px-12 py-6 radius-8 d-inline-flex align-items-center gap-1 text-nowrap AjaxModal"
                                    data-ajax-modal="${escapeHtml(r.details_url)}"
                                    data-size="xl" title="View Details">
                                    <i class="ri-eye-line"></i> Details
                                </a>
                            </td>
                        </tr>
                    `;
                });

                $tbody.html(html);
                $('#footMrCount').text(filtered.length);
                $('#footUniqueTeachers').text(sumTeachers);
                $('#footUniqueLibraries').text(sumLibraries);
                $('#footTotalUnique').text(sumUnique);
                $('#footTotalRaw').text(sumRaw);
                $tfoot.removeClass('d-none');
            }

            function escapeHtml(text) {
                if (!text) return '';
                return String(text).replace(/[&<>"']/g, function(m) {
                    return ({
                        '&': '&amp;',
                        '<': '&lt;',
                        '>': '&gt;',
                        '"': '&quot;',
                        "'": '&#039;'
                    })[m];
                });
            }

            $searchInput.on('keyup input', function() {
                renderTableRows(currentRows);
            });

            $('#filterPeriod').on('change', function() {
                syncPeriodVisibility();
                if ($(this).val() !== 'custom') {
                    loadReportData();
                }
            });

            $('#filterYear, #filterType, #filterVisitType, #filterStatus, #filterUserId').on('change', function() {
                loadReportData();
            });

            $('#btnApplyFilter').on('click', loadReportData);

            $('#btnResetFilter').on('click', function() {
                $filterForm[0].reset();
                $('#filterUserId').val(null).trigger('change.select2');
                $periodSelect.val('current_quarter');
                syncPeriodVisibility();
                $searchInput.val('');
                loadReportData();
            });

            // Print using global ReportPrint format
            $('#btnPrintReport').on('click', function() {
                const search = $.trim($searchInput.val()).toLowerCase();
                const filtered = !search ? currentRows : currentRows.filter(function(r) {
                    return (r.mr_name && r.mr_name.toLowerCase().includes(search)) ||
                           (r.mr_phone && r.mr_phone.toLowerCase().includes(search)) ||
                           (r.employee_id && r.employee_id.toLowerCase().includes(search));
                });

                let sumTeachers = 0, sumLibraries = 0, sumUnique = 0, sumRaw = 0;
                const rowsToPrint = filtered.map(function(r, idx) {
                    const uT = parseInt(r.unique_teacher_visits || 0, 10);
                    const uL = parseInt(r.unique_library_visits || 0, 10);
                    const tU = parseInt(r.total_unique_visits || 0, 10);
                    const tR = parseInt(r.total_raw_visits || 0, 10);

                    sumTeachers += uT;
                    sumLibraries += uL;
                    sumUnique += tU;
                    sumRaw += tR;

                    const mrLabel = r.employee_id && r.employee_id !== '—'
                        ? `${r.mr_name} (${r.employee_id})`
                        : r.mr_name;

                    return [
                        { text: idx + 1, align: 'center' },
                        { text: mrLabel, align: 'left', className: 'fw-bold' },
                        { text: `${uT} (Raw: ${r.raw_teacher_visits || 0})`, align: 'center' },
                        { text: `${uL} (Raw: ${r.raw_library_visits || 0})`, align: 'center' },
                        { text: tU, align: 'center', className: 'fw-bold' },
                        { text: `${tR} (Prod: ${r.specimen_raw_visits || 0} | Visit: ${r.visit_only_raw_visits || 0})`, align: 'center' }
                    ];
                });

                window.ReportPrint.print({
                    title: 'Specimen Visit Report (Quarter-Based Unique Count)',
                    subtitle: $('#activePeriodBadge').text() || 'Current Quarter',
                    orientation: 'landscape',
                    columns: [
                        '#', 'Marketing Representative', 'Unique Teacher Visits',
                        'Unique Library Visits', 'Total Unique Visits', 'Total Actual Visits (Raw)'
                    ],
                    rows: rowsToPrint,
                    footerRows: [[
                        { text: `Total (${filtered.length} MRs):`, colspan: 2, align: 'right' },
                        { text: sumTeachers, align: 'center' },
                        { text: sumLibraries, align: 'center' },
                        { text: sumUnique, align: 'center' },
                        { text: sumRaw, align: 'center' }
                    ]]
                });
            });

            // Export CSV
            $('#btnExportCsv').on('click', function() {
                if (!currentRows || currentRows.length === 0) {
                    alert('No data to export.');
                    return;
                }

                let csv =
                    'Marketing Representative,Phone,Employee ID,Unique Teacher Visits,Unique Library Visits,Total Unique Visits,With Specimen Visits,Visit Only Visits,Total Actual Visits (Raw),Total Books Given\n';
                currentRows.forEach(function(r) {
                    csv += `"${(r.mr_name || '').replace(/"/g, '""')}",` +
                        `"${(r.mr_phone || '').replace(/"/g, '""')}",` +
                        `"${(r.employee_id || '').replace(/"/g, '""')}",` +
                        `${r.unique_teacher_visits || 0},` +
                        `${r.unique_library_visits || 0},` +
                        `${r.total_unique_visits || 0},` +
                        `${r.specimen_raw_visits || 0},` +
                        `${r.visit_only_raw_visits || 0},` +
                        `${r.total_raw_visits || 0},` +
                        `${r.total_books_given || 0}\n`;
                });

                const blob = new Blob([csv], {
                    type: 'text/csv;charset=utf-8;'
                });
                const link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.setAttribute('download', 'Specimen_Visit_Quarter_Report_' + (currentFilters
                    .period_label || 'data').replace(/[^a-zA-Z0-9_-]/g, '_') + '.csv');
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            });

            // Initialize Select2 via global S2 helper (same as daily_visit report)
            if (window.S2 && typeof window.S2.auto === 'function') {
                window.S2.auto('#visitReportFilterForm');
            } else if ($.fn.select2) {
                $('#filterUserId').select2({
                    ajax: {
                        url: "{{ route('marketing-representative.marketing-representatives.select2') }}",
                        dataType: 'json',
                        delay: 250,
                        data: function(params) {
                            return { q: params ? params.term : '' };
                        },
                        processResults: function(data) {
                            return Array.isArray(data?.results) ? { results: data.results } : { results: data };
                        }
                    },
                    placeholder: 'All Representatives',
                    allowClear: true,
                    width: '100%'
                });
            }

            // Initial load
            loadReportData();
        });
    </script>
@endsection
