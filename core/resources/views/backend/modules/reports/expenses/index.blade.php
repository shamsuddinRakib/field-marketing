@extends('backend.layouts.master')

@section('meta')
    <title>Expense &amp; Fund Report | {{ config('app.name', 'Field Marketing') }}</title>
    <style>
        #expenseReportFilterForm .select2-container {
            width: 100% !important;
        }

        #expenseReportFilterForm .select2-container--default .select2-selection--single {
            height: 40px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            display: flex;
            align-items: center;
        }

        #expenseReportFilterForm .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px;
            padding-left: 12px;
            padding-right: 30px;
        }

        #expenseReportFilterForm .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 38px;
        }

        #expenseReportFilterForm .select2-container--default .select2-selection--single .select2-selection__clear {
            position: relative;
            z-index: 2;
            margin-right: 4px;
        }
    </style>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-1">Expense &amp; Fund Report (MR-Wise Tracking)</h6>
            <p class="text-sm text-secondary-light mb-0">
                Track representative posted &amp; draft expenses, category spending, delivered company funds, and live balance in hand.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2 d-print-none">
            <a href="{{ route('expenses.index') }}"
                class="btn btn-outline-secondary btn-sm px-12 py-8 radius-8 d-inline-flex align-items-center gap-1">
                <iconify-icon icon="solar:arrow-left-outline" class="text-lg"></iconify-icon>
                Back to Expenses
            </a>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="card mb-24 d-print-none">
        <div class="card-body">
            <form id="expenseReportFilterForm" onsubmit="return false;">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-xl-2 col-lg-3 col-md-6">
                        <label class="form-label fw-medium mb-1">From Date</label>
                        <input type="date" id="filterFromDate" name="from_date" class="form-control">
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6">
                        <label class="form-label fw-medium mb-1">To Date</label>
                        <input type="date" id="filterToDate" name="to_date" class="form-control">
                    </div>

                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label class="form-label fw-medium mb-1">Representative</label>
                        <select id="filterUserId" name="user_id" class="form-control js-s2"
                            data-placeholder="All Representatives" data-allow-clear="true">
                            <option value="">All Representatives</option>
                            @foreach ($mrs as $mr)
                                <option value="{{ $mr->id }}">{{ $mr->name }} ({{ $mr->employee_id ?? 'N/A' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6">
                        <label class="form-label fw-medium mb-1">Category</label>
                        <select id="filterCategoryId" name="category_id" class="form-select">
                            <option value="">All Categories</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-1 col-lg-2 col-md-4">
                        <label class="form-label fw-medium mb-1">Status</label>
                        <select id="filterStatus" name="status" class="form-select">
                            <option value="all" selected>All</option>
                            <option value="posted">Posted</option>
                            <option value="draft">Draft</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>

                    <div class="col-xl-auto col-md-8 d-flex gap-2">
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
        {{-- Total Posted Expense --}}
        <div class="col-xl col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-1 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Total Posted Expense</p>
                            <h5 class="mb-0 fw-bold text-danger-main" id="kpiTotalPosted">৳ 0.00</h5>
                        </div>
                        <div class="w-44-px h-44-px bg-danger-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:bill-check-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Approved &amp; deducted from fund
                    </p>
                </div>
            </div>
        </div>

        {{-- Pending / Draft Expense --}}
        <div class="col-xl col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-3 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Draft / Pending Expense</p>
                            <h5 class="mb-0 fw-bold text-warning-main" id="kpiTotalDraft">৳ 0.00</h5>
                        </div>
                        <div class="w-44-px h-44-px bg-warning-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:clock-circle-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Awaiting posting approval
                    </p>
                </div>
            </div>
        </div>

        {{-- Total Fund Received --}}
        <div class="col-xl col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-2 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Total Fund Received</p>
                            <h5 class="mb-0 fw-bold text-info-main" id="kpiTotalFundReceived">৳ 0.00</h5>
                        </div>
                        <div class="w-44-px h-44-px bg-info-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:hand-money-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Delivered company funds in period
                    </p>
                </div>
            </div>
        </div>

        {{-- Live Current Fund Balance --}}
        <div class="col-xl col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-4 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Live Fund Balance</p>
                            <h5 class="mb-0 fw-bold text-success-main" id="kpiTotalFundBalance">৳ 0.00</h5>
                        </div>
                        <div class="w-44-px h-44-px bg-success-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:wallet-money-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Current remaining MR expense fund
                    </p>
                </div>
            </div>
        </div>

        {{-- Total Entries --}}
        <div class="col-xl col-md-6 col-sm-12">
            <div class="card shadow-none border bg-gradient-start-5 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Expense Entries</p>
                            <h5 class="mb-0 fw-bold text-primary-main" id="kpiTotalEntries">0</h5>
                        </div>
                        <div class="w-44-px h-44-px bg-primary-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:document-text-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Across <span id="kpiTotalMrs">0</span> Representatives
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Report Table Card --}}
    <div class="card basic-data-table">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <h5 class="card-title mb-0">Representative Expense &amp; Fund Summary</h5>
                <span id="activePeriodBadge"
                    class="badge bg-primary-50 text-primary-600 fw-semibold px-12 py-6 radius-4">Loading...</span>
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
                <table class="table bordered-table mb-0 align-middle" id="expenseReportTable">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 55px;">#</th>
                            <th>Marketing Representative</th>
                            <th class="text-center">Entries</th>
                            <th class="text-end">Posted Expense</th>
                            <th class="text-end">Draft / Pending</th>
                            <th class="text-end">Fund Received</th>
                            <th class="text-end">Current Fund Balance</th>
                            <th class="text-end d-print-none" style="width: 130px;">Action</th>
                        </tr>
                    </thead>
                    <tbody id="reportTableBody">
                        <tr>
                            <td colspan="8" class="text-center py-4 text-secondary-light">Loading expense data...</td>
                        </tr>
                    </tbody>
                    <tfoot class="table-light d-none" id="reportTableFoot">
                        <tr class="fw-bold">
                            <td colspan="2" class="text-end">Total (<span id="footMrCount">0</span> MRs):</td>
                            <td class="text-center" id="footEntriesCount">0</td>
                            <td class="text-end text-danger-main" id="footPostedAmt">৳ 0.00</td>
                            <td class="text-end text-warning-main" id="footDraftAmt">৳ 0.00</td>
                            <td class="text-end text-info-main" id="footFundReceived">৳ 0.00</td>
                            <td class="text-end text-success-main" id="footFundBalance">৳ 0.00</td>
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
            const $filterForm  = $('#expenseReportFilterForm');
            const $tbody       = $('#reportTableBody');
            const $tfoot       = $('#reportTableFoot');
            const $searchInput = $('#reportSearchInput');
            let currentRows    = [];
            let currentFilters = {};

            function formatMoney(val) {
                const n = Number(val || 0);
                return '৳ ' + n.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            function escapeHtml(text) {
                if (!text) return '';
                return String(text).replace(/[&<>"']/g, function(m) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[m];
                });
            }

            function loadReportData() {
                $tbody.html('<tr><td colspan="8" class="text-center py-4 text-secondary-light"><div class="spinner-border spinner-border-sm text-primary me-2"></div>Loading expense summary...</td></tr>');
                $tfoot.addClass('d-none');

                $.ajax({
                    url: "{{ route('report.expenses.list') }}",
                    type: 'POST',
                    data: $filterForm.serialize(),
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    success: function(res) {
                        if (!res || !res.ok) {
                            $tbody.html('<tr><td colspan="8" class="text-center py-4 text-danger">Failed to load report data.</td></tr>');
                            return;
                        }

                        currentRows    = res.rows || [];
                        currentFilters = res.filters || {};

                        $('#kpiTotalPosted').text(formatMoney(res.summary.total_posted_amount));
                        $('#kpiTotalDraft').text(formatMoney(res.summary.total_draft_amount));
                        $('#kpiTotalFundReceived').text(formatMoney(res.summary.total_fund_received));
                        $('#kpiTotalFundBalance').text(formatMoney(res.summary.total_fund_balance));
                        $('#kpiTotalEntries').text(Number(res.summary.total_entries || 0).toLocaleString());
                        $('#kpiTotalMrs').text(Number(res.summary.total_mrs || 0).toLocaleString());

                        let badgeText = res.filters.period_label || 'All Time';
                        if (res.filters.category_name) {
                            badgeText += ' • ' + res.filters.category_name;
                        }
                        if (res.filters.status && res.filters.status !== 'all') {
                            badgeText += ' (' + res.filters.status.toUpperCase() + ')';
                        }
                        $('#activePeriodBadge').text(badgeText);

                        renderTableRows(currentRows);
                    },
                    error: function() {
                        $tbody.html('<tr><td colspan="8" class="text-center py-4 text-danger">An error occurred while fetching data.</td></tr>');
                    }
                });
            }

            function renderTableRows(rows) {
                const search = ($searchInput.val() || '').trim().toLowerCase();
                const filtered = rows.filter(function(r) {
                    if (!search) return true;
                    return (r.mr_name && r.mr_name.toLowerCase().includes(search)) ||
                           (r.employee_id && String(r.employee_id).toLowerCase().includes(search)) ||
                           (r.mr_phone && String(r.mr_phone).toLowerCase().includes(search));
                });

                if (filtered.length === 0) {
                    $tbody.html('<tr><td colspan="8" class="text-center py-4 text-secondary-light">No expense or fund records found for the selected filters.</td></tr>');
                    $tfoot.addClass('d-none');
                    return;
                }

                let html = '';
                let sumEntries = 0, sumPosted = 0, sumDraft = 0, sumFundRec = 0, sumFundBal = 0;

                filtered.forEach(function(r, idx) {
                    sumEntries += Number(r.total_entries || 0);
                    sumPosted  += Number(r.posted_amount || 0);
                    sumDraft   += Number(r.draft_amount || 0);
                    sumFundRec += Number(r.fund_received || 0);
                    sumFundBal += Number(r.current_fund_balance || 0);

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
                                <span class="badge bg-neutral-100 text-dark px-10 py-4 radius-4 fw-semibold">${r.total_entries}</span>
                                <div class="text-xs text-secondary-light mt-1">P: ${r.posted_count} | D: ${r.draft_count}</div>
                            </td>
                            <td class="text-end fw-bold text-danger-main">${formatMoney(r.posted_amount)}</td>
                            <td class="text-end fw-semibold text-warning-main">${formatMoney(r.draft_amount)}</td>
                            <td class="text-end fw-semibold text-info-main">
                                ${formatMoney(r.fund_received)}
                                <div class="text-xs text-secondary-light">${r.fund_count} distributions</div>
                            </td>
                            <td class="text-end fw-bold text-success-main">${formatMoney(r.current_fund_balance)}</td>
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
                $('#footEntriesCount').text(sumEntries);
                $('#footPostedAmt').text(formatMoney(sumPosted));
                $('#footDraftAmt').text(formatMoney(sumDraft));
                $('#footFundReceived').text(formatMoney(sumFundRec));
                $('#footFundBalance').text(formatMoney(sumFundBal));
                $tfoot.removeClass('d-none');
            }

            $searchInput.on('keyup input', function() {
                renderTableRows(currentRows);
            });

            $('#filterUserId, #filterCategoryId, #filterStatus').on('change', loadReportData);
            $('#btnApplyFilter').on('click', loadReportData);

            $('#btnResetFilter').on('click', function() {
                $filterForm[0].reset();
                $('#filterUserId').val(null).trigger('change');
                $searchInput.val('');
                loadReportData();
            });

            // Print using global ReportPrint format
            $('#btnPrintReport').on('click', function() {
                const search = $.trim($searchInput.val()).toLowerCase();
                const filtered = !search ? currentRows : currentRows.filter(function(r) {
                    return (r.mr_name && String(r.mr_name).toLowerCase().includes(search)) ||
                           (r.employee_id && String(r.employee_id).toLowerCase().includes(search)) ||
                           (r.mr_phone && String(r.mr_phone).toLowerCase().includes(search));
                });

                let sumEntries = 0, sumPosted = 0, sumDraft = 0, sumFundRec = 0, sumFundBal = 0;
                const rowsToPrint = filtered.map(function(r, idx) {
                    const ent = Number(r.total_entries || 0);
                    const pos = Number(r.posted_amount || 0);
                    const drf = Number(r.draft_amount || 0);
                    const rec = Number(r.fund_received || 0);
                    const bal = Number(r.current_fund_balance || 0);

                    sumEntries += ent;
                    sumPosted  += pos;
                    sumDraft   += drf;
                    sumFundRec += rec;
                    sumFundBal += bal;

                    const mrLabel = r.employee_id && r.employee_id !== '—'
                        ? `${r.mr_name} (${r.employee_id})`
                        : r.mr_name;

                    return [
                        { text: idx + 1, align: 'center' },
                        { text: mrLabel, align: 'left', className: 'fw-bold' },
                        { text: `${ent} (P: ${r.posted_count || 0} | D: ${r.draft_count || 0})`, align: 'center' },
                        { text: formatMoney(pos), align: 'right', className: 'fw-bold' },
                        { text: formatMoney(drf), align: 'right' },
                        { text: `${formatMoney(rec)} (${r.fund_count || 0} dist.)`, align: 'right' },
                        { text: formatMoney(bal), align: 'right', className: 'fw-bold' }
                    ];
                });

                window.ReportPrint.print({
                    title: 'Expense & Fund Report',
                    subtitle: $('#activePeriodBadge').text() || 'All Time',
                    orientation: 'landscape',
                    columns: [
                        '#', 'Marketing Representative', 'Entries', 'Posted Expense',
                        'Draft / Pending', 'Fund Received', 'Current Fund Balance'
                    ],
                    rows: rowsToPrint,
                    footerRows: [[
                        { text: `Total (${filtered.length} MRs):`, colspan: 2, align: 'right' },
                        { text: sumEntries, align: 'center' },
                        { text: formatMoney(sumPosted), align: 'right' },
                        { text: formatMoney(sumDraft), align: 'right' },
                        { text: formatMoney(sumFundRec), align: 'right' },
                        { text: formatMoney(sumFundBal), align: 'right' }
                    ]]
                });
            });

            $('#btnExportCsv').on('click', function() {
                if (!currentRows || currentRows.length === 0) {
                    alert('No data to export.');
                    return;
                }

                let csv = 'Marketing Representative,Phone,Employee ID,Total Entries,Posted Count,Draft Count,Posted Expense,Draft Expense,Fund Received,Current Fund Balance\n';
                currentRows.forEach(function(r) {
                    csv += `"${(r.mr_name || '').replace(/"/g, '""')}",` +
                           `"${(r.mr_phone || '').replace(/"/g, '""')}",` +
                           `"${(r.employee_id || '').replace(/"/g, '""')}",` +
                           `${r.total_entries || 0},` +
                           `${r.posted_count || 0},` +
                           `${r.draft_count || 0},` +
                           `${Number(r.posted_amount || 0).toFixed(2)},` +
                           `${Number(r.draft_amount || 0).toFixed(2)},` +
                           `${Number(r.fund_received || 0).toFixed(2)},` +
                           `${Number(r.current_fund_balance || 0).toFixed(2)}\n`;
                });

                const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                const link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.setAttribute('download', 'Expense_Fund_Report_' + (currentFilters.period_label || 'All_Time').replace(/[^a-zA-Z0-9_-]/g, '_') + '.csv');
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            });

            if ($.fn.select2) {
                $('#filterUserId').select2({
                    placeholder: 'All Representatives',
                    allowClear: true,
                    width: '100%'
                });
            }

            loadReportData();
        });
    </script>
@endsection
