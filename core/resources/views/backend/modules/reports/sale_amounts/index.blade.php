@extends('backend.layouts.master')

@section('meta')
    <title>Sale Amount Report | {{ config('app.name', 'Field Marketing') }}</title>
    <style>
        #saleReportFilterForm .select2-container {
            width: 100% !important;
        }

        #saleReportFilterForm .select2-container--default .select2-selection--single {
            height: 40px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            display: flex;
            align-items: center;
        }

        #saleReportFilterForm .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px;
            padding-left: 12px;
            padding-right: 30px;
        }

        #saleReportFilterForm .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 38px;
        }

        #saleReportFilterForm .select2-container--default .select2-selection--single .select2-selection__clear {
            position: relative;
            z-index: 2;
            margin-right: 4px;
        }
    </style>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-1">Sale Amount Report (Spot Sale &amp; Cash Tracking)</h6>
            <p class="text-sm text-secondary-light mb-0">
                Track representative spot sales, book quantities, cash transferred to admin, and live sales balance in hand.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2 d-print-none">
            <a href="{{ route('spot-sales.index') }}"
                class="btn btn-outline-secondary btn-sm px-12 py-8 radius-8 d-inline-flex align-items-center gap-1">
                <iconify-icon icon="solar:arrow-left-outline" class="text-lg"></iconify-icon>
                Back to Spot Sales
            </a>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="card mb-24 d-print-none">
        <div class="card-body">
            <form id="saleReportFilterForm" onsubmit="return false;">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-xl-2 col-lg-3 col-md-6">
                        <label class="form-label fw-medium mb-1">From Date</label>
                        <input type="date" id="filterFromDate" name="from_date" class="form-control" placeholder="Select date">
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6">
                        <label class="form-label fw-medium mb-1">To Date</label>
                        <input type="date" id="filterToDate" name="to_date" class="form-control" placeholder="Select date">
                    </div>

                    <div class="col-xl-3 col-lg-3 col-md-6">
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
                        <label class="form-label fw-medium mb-1">Customer Type</label>
                        <select id="filterType" name="type" class="form-select">
                            <option value="all" selected>All Customers</option>
                            <option value="teacher">Teacher Only</option>
                            <option value="library">Library Only</option>
                            <option value="student">Student Only</option>
                        </select>
                    </div>

                    <div class="col-xl-auto col-md-12 d-flex gap-2">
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
        {{-- Total Spot Sale --}}
        <div class="col-xl col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-1 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Total Spot Sale</p>
                            <h5 class="mb-0 fw-bold text-primary-main" id="kpiTotalSpotSale">৳ 0.00</h5>
                        </div>
                        <div class="w-44-px h-44-px bg-primary-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:cart-check-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Gross spot sales collected
                    </p>
                </div>
            </div>
        </div>

        {{-- Sale Amount Transfer --}}
        <div class="col-xl col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-2 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Sale Amount Transfer</p>
                            <h5 class="mb-0 fw-bold text-success-main" id="kpiSaleAmtTransfer">৳ 0.00</h5>
                        </div>
                        <div class="w-44-px h-44-px bg-success-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:check-read-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Cash transferred to Admin
                    </p>
                </div>
            </div>
        </div>

        {{-- Current Spot Sale Amount --}}
        <div class="col-xl col-md-6 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-3 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Current Spot Amount</p>
                            <h5 class="mb-0 fw-bold text-warning-main" id="kpiCurrentSpotSaleAmount">৳ 0.00</h5>
                        </div>
                        <div class="w-44-px h-44-px bg-warning-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:wallet-money-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Spot sale cash remaining in hand
                    </p>
                </div>
            </div>
        </div>

        {{-- Total Books Sold --}}
        <div class="col-xl col-md-6 col-sm-12">
            <div class="card shadow-none border bg-gradient-start-4 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Total Books Sold</p>
                            <h5 class="mb-0 fw-bold" id="kpiTotalBooksSold">0</h5>
                        </div>
                        <div class="w-44-px h-44-px bg-info rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:book-bookmark-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Across <span id="kpiTotalMrs">0</span> representatives (<span id="kpiTotalSalesCount">0</span> sales)
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Report Table Card --}}
    <div class="card basic-data-table">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <h5 class="card-title mb-0">Representative Spot Sale Summary</h5>
                <span id="activePeriodBadge" class="badge bg-primary-50 text-primary-600 fw-semibold px-12 py-6 radius-4">Loading...</span>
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
                <table class="table bordered-table mb-0 align-middle" id="saleReportTable">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th>Marketing Representative</th>
                            <th class="text-end">Total Spot Sale</th>
                            <th class="text-end">Transfer to Admin</th>
                            <th class="text-end">Current Amount (Hand)</th>
                            <th class="text-center">Books Sold</th>
                            <th class="text-end">Teacher Sales</th>
                            <th class="text-end">Library Sales</th>
                            <th class="text-end">Student Sales</th>
                            <th class="text-end d-print-none" style="width: 130px;">Action</th>
                        </tr>
                    </thead>
                    <tbody id="reportTableBody">
                        <tr>
                            <td colspan="10" class="text-center py-4 text-secondary-light">Loading report data...</td>
                        </tr>
                    </tbody>
                    <tfoot class="table-light d-none" id="reportTableFoot">
                        <tr class="fw-bold">
                            <td colspan="2" class="text-end">Total (<span id="footMrCount">0</span> MRs):</td>
                            <td class="text-end text-primary-main" id="footTotalSpotSale">৳ 0.00</td>
                            <td class="text-end text-success-main" id="footSaleAmtTransfer">৳ 0.00</td>
                            <td class="text-end text-warning-main" id="footCurrentSpotSaleAmount">৳ 0.00</td>
                            <td class="text-center" id="footTotalBooksSold">0</td>
                            <td class="text-end" id="footTeacherSales">৳ 0.00</td>
                            <td class="text-end" id="footLibrarySales">৳ 0.00</td>
                            <td class="text-end" id="footStudentSales">৳ 0.00</td>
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
            const $filterForm    = $('#saleReportFilterForm');
            const $tbody         = $('#reportTableBody');
            const $tfoot         = $('#reportTableFoot');
            const $searchInput   = $('#reportSearchInput');
            let currentRows      = [];
            let currentFilters   = {};

            function formatMoney(amount) {
                return '৳ ' + parseFloat(amount || 0).toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            // Load Report Data via AJAX
            function loadReportData() {
                $tbody.html(
                    '<tr><td colspan="10" class="text-center py-4 text-secondary-light"><div class="spinner-border spinner-border-sm text-primary me-2"></div>Calculating spot sales &amp; transfers...</td></tr>'
                );
                $tfoot.addClass('d-none');

                const data = $filterForm.serialize();

                $.ajax({
                    url: "{{ route('report.sale-amounts.list') }}",
                    type: 'POST',
                    data: data,
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}'
                    },
                    dataType: 'json',
                    success: function(res) {
                        if (!res || !res.ok) {
                            $tbody.html(
                                '<tr><td colspan="10" class="text-center py-4 text-danger">Failed to load report data.</td></tr>'
                            );
                            return;
                        }

                        currentRows    = res.rows || [];
                        currentFilters = res.filters || {};

                        // Update Active Header Badges
                        $('#activePeriodBadge').text(currentFilters.period_label || 'All Time');
                        if (currentFilters.from_date || currentFilters.to_date) {
                            const fDate = currentFilters.from_date || '';
                            const tDate = currentFilters.to_date || '';
                            const dateText = (fDate && tDate && fDate !== tDate)
                                ? '(' + fDate + ' to ' + tDate + ')'
                                : '(' + (fDate || tDate) + ')';
                            $('#activeDateSpan').text(dateText).show();
                        } else {
                            $('#activeDateSpan').text('(All Time)').hide();
                        }

                        // Update Top KPI Cards
                        const s = res.summary || {};
                        $('#kpiTotalSpotSale').text(formatMoney(s.total_spot_sale));
                        $('#kpiSaleAmtTransfer').text(formatMoney(s.sale_amt_transfer));
                        $('#kpiCurrentSpotSaleAmount').text(formatMoney(s.current_spot_sale_amount));
                        $('#kpiTotalBooksSold').text((s.total_books_sold || 0).toLocaleString());
                        $('#kpiTotalMrs').text(s.total_mrs || 0);
                        $('#kpiTotalSalesCount').text(s.total_sales_count || 0);

                        renderRows(currentRows);
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON?.message || (xhr.status ? `Error (${xhr.status}) while loading the report.` : 'An error occurred while loading the report.');
                        $tbody.html(
                            '<tr><td colspan="10" class="text-center py-4 text-danger">' + escapeHtml(msg) + '</td></tr>'
                        );
                    }
                });
            }

            // Render Table Rows with Client Filtering
            function renderRows(rows) {
                const search = $.trim($searchInput.val()).toLowerCase();
                let filtered = rows;

                if (search !== '') {
                    filtered = rows.filter(function(r) {
                        return (r.mr_name && r.mr_name.toLowerCase().includes(search)) ||
                               (r.employee_id && r.employee_id.toLowerCase().includes(search)) ||
                               (r.mr_phone && r.mr_phone.toLowerCase().includes(search));
                    });
                }

                if (!filtered.length) {
                    $tbody.html(
                        '<tr><td colspan="10" class="text-center py-4 text-secondary-light">No spot sale records found for the selected criteria.</td></tr>'
                    );
                    $tfoot.addClass('d-none');
                    return;
                }

                let html = '';
                let footSpotSale = 0, footTransfer = 0, footCurrent = 0, footBooks = 0;
                let footTeacher = 0, footLibrary = 0, footStudent = 0;

                filtered.forEach(function(r, idx) {
                    footSpotSale += parseFloat(r.total_spot_sale || 0);
                    footTransfer += parseFloat(r.sale_amt_transfer || 0);
                    footCurrent  += parseFloat(r.current_spot_sale_amount || 0);
                    footBooks    += parseInt(r.total_books_sold || 0, 10);
                    footTeacher  += parseFloat(r.teacher_sales_amt || 0);
                    footLibrary  += parseFloat(r.library_sales_amt || 0);
                    footStudent  += parseFloat(r.student_sales_amt || 0);

                    const empBadge = r.employee_id && r.employee_id !== '—'
                        ? '<span class="badge bg-primary-50 text-primary-600 text-xs radius-4 px-8 py-2">' + escapeHtml(r.employee_id) + '</span>'
                        : '';

                    html += '<tr>' +
                        '<td>' + (idx + 1) + '</td>' +
                        '<td>' +
                            '<div class="d-flex align-items-center gap-2">' +
                                '<div>' +
                                    '<strong class="d-block">' + escapeHtml(r.mr_name) + '</strong>' +
                                    '<div class="text-xs text-secondary-light d-flex align-items-center gap-2">' +
                                        (r.mr_phone && r.mr_phone !== '—' ? '<span><iconify-icon icon="solar:phone-outline"></iconify-icon> ' + escapeHtml(r.mr_phone) + '</span>' : '') +
                                        empBadge +
                                    '</div>' +
                                '</div>' +
                            '</div>' +
                        '</td>' +
                        '<td class="text-end fw-bold text-primary-main">' + formatMoney(r.total_spot_sale) + '</td>' +
                        '<td class="text-end fw-bold text-success-main">' + formatMoney(r.sale_amt_transfer) + '</td>' +
                        '<td class="text-end fw-bold text-warning-main">' + formatMoney(r.current_spot_sale_amount) + '</td>' +
                        '<td class="text-center"><span class="badge bg-info-50 text-info-600 px-10 py-4 radius-4 fw-semibold">' + (r.total_books_sold || 0).toLocaleString() + '</span></td>' +
                        '<td class="text-end text-secondary">' + formatMoney(r.teacher_sales_amt) + '</td>' +
                        '<td class="text-end text-secondary">' + formatMoney(r.library_sales_amt) + '</td>' +
                        '<td class="text-end text-secondary">' + formatMoney(r.student_sales_amt) + '</td>' +
                        '<td class="text-end d-print-none">' +
                            '<a href="#" class="btn btn-sm btn-outline-primary px-12 py-6 radius-8 d-inline-flex align-items-center gap-1 AjaxModal" ' +
                               'data-ajax-modal="' + r.details_url + '" data-size="xl" title="View Sale &amp; Product Details">' +
                                '<iconify-icon icon="solar:eye-outline"></iconify-icon> Details' +
                            '</a>' +
                        '</td>' +
                    '</tr>';
                });

                $tbody.html(html);

                // Update Foot Totals
                $('#footMrCount').text(filtered.length);
                $('#footTotalSpotSale').text(formatMoney(footSpotSale));
                $('#footSaleAmtTransfer').text(formatMoney(footTransfer));
                $('#footCurrentSpotSaleAmount').text(formatMoney(footCurrent));
                $('#footTotalBooksSold').text(footBooks.toLocaleString());
                $('#footTeacherSales').text(formatMoney(footTeacher));
                $('#footLibrarySales').text(formatMoney(footLibrary));
                $('#footStudentSales').text(formatMoney(footStudent));
                $tfoot.removeClass('d-none');
            }

            function escapeHtml(text) {
                if (text === null || text === undefined) return '';
                return String(text)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            // Search input filter
            $searchInput.on('input', function() {
                renderRows(currentRows);
            });

            let isResetting = false;

            // Auto-fetch when Representative, Customer Type, or dates change
            $('#filterUserId, #filterType, #filterFromDate, #filterToDate').on('change', function() {
                if (!isResetting) {
                    loadReportData();
                }
            });

            // Filter Apply & Reset
            $('#btnApplyFilter').on('click', function() {
                loadReportData();
            });

            $('#btnResetFilter').on('click', function() {
                isResetting = true;
                $filterForm[0].reset();
                $('#filterUserId').val(null).trigger('change');
                $('#filterType').val('all');
                isResetting = false;
                loadReportData();
            });

            // Print using global ReportPrint format
            $('#btnPrintReport').on('click', function() {
                const search = ($searchInput.val() || '').trim().toLowerCase();
                const filtered = !search ? currentRows : currentRows.filter(function(r) {
                    return (r.mr_name && r.mr_name.toLowerCase().includes(search)) ||
                           (r.mr_phone && r.mr_phone.toLowerCase().includes(search)) ||
                           (r.employee_id && r.employee_id.toLowerCase().includes(search));
                });

                let footSpotSale = 0, footTransfer = 0, footCurrent = 0, footBooks = 0;
                let footTeacher = 0, footLibrary = 0, footStudent = 0;

                const rowsToPrint = filtered.map(function(r, idx) {
                    footSpotSale += parseFloat(r.total_spot_sale || 0);
                    footTransfer += parseFloat(r.sale_amt_transfer || 0);
                    footCurrent  += parseFloat(r.current_spot_sale_amount || 0);
                    footBooks    += parseInt(r.total_books_sold || 0, 10);
                    footTeacher  += parseFloat(r.teacher_sales_amt || 0);
                    footLibrary  += parseFloat(r.library_sales_amt || 0);
                    footStudent  += parseFloat(r.student_sales_amt || 0);

                    const mrLabel = r.employee_id && r.employee_id !== '—'
                        ? `${r.mr_name} (${r.employee_id})`
                        : r.mr_name;

                    return [
                        { text: idx + 1, align: 'center' },
                        { text: mrLabel, align: 'left', className: 'fw-bold' },
                        { text: formatMoney(r.total_spot_sale), align: 'right', className: 'fw-bold' },
                        { text: formatMoney(r.sale_amt_transfer), align: 'right' },
                        { text: formatMoney(r.current_spot_sale_amount), align: 'right', className: 'fw-bold' },
                        { text: (r.total_books_sold || 0).toLocaleString(), align: 'center' },
                        { text: formatMoney(r.teacher_sales_amt), align: 'right' },
                        { text: formatMoney(r.library_sales_amt), align: 'right' },
                        { text: formatMoney(r.student_sales_amt), align: 'right' }
                    ];
                });

                window.ReportPrint.print({
                    title: 'Sale Amount Report (Spot Sale & Cash Tracking)',
                    subtitle: $('#activePeriodBadge').text() || 'All Time',
                    orientation: 'landscape',
                    columns: [
                        '#', 'Marketing Representative', 'Total Spot Sale', 'Transfer to Admin',
                        'Current Amount (Hand)', 'Books Sold', 'Teacher Sales', 'Library Sales', 'Student Sales'
                    ],
                    rows: rowsToPrint,
                    footerRows: [[
                        { text: `Total (${filtered.length} MRs):`, colspan: 2, align: 'right' },
                        { text: formatMoney(footSpotSale), align: 'right' },
                        { text: formatMoney(footTransfer), align: 'right' },
                        { text: formatMoney(footCurrent), align: 'right' },
                        { text: footBooks.toLocaleString(), align: 'center' },
                        { text: formatMoney(footTeacher), align: 'right' },
                        { text: formatMoney(footLibrary), align: 'right' },
                        { text: formatMoney(footStudent), align: 'right' }
                    ]]
                });
            });

            // Export CSV
            $('#btnExportCsv').on('click', function() {
                if (!currentRows.length) {
                    alert('No data available to export.');
                    return;
                }

                let csv = 'SL,MR Name,Employee ID,Phone,Total Spot Sale,Sale Amount Transfer,Current Spot Amount,Books Sold,Teacher Sales,Library Sales,Student Sales\n';

                currentRows.forEach(function(r, idx) {
                    csv += [
                        idx + 1,
                        '"' + (r.mr_name || '').replace(/"/g, '""') + '"',
                        '"' + (r.employee_id || '').replace(/"/g, '""') + '"',
                        '"' + (r.mr_phone || '').replace(/"/g, '""') + '"',
                        r.total_spot_sale || 0,
                        r.sale_amt_transfer || 0,
                        r.current_spot_sale_amount || 0,
                        r.total_books_sold || 0,
                        r.teacher_sales_amt || 0,
                        r.library_sales_amt || 0,
                        r.student_sales_amt || 0,
                    ].join(',') + '\n';
                });

                const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'sale_amount_report_' + (currentFilters.from_date || 'all_time') + '.csv';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
            });

            // Init Select2 on Representative dropdown
            if ($.fn.select2) {
                $('#filterUserId').select2({
                    placeholder: 'All Representatives',
                    allowClear: true,
                    width: '100%'
                });
            } else if (window.S2 && typeof window.S2.auto === 'function') {
                window.S2.auto($('#saleReportFilterForm'));
            }

            // Initial load
            loadReportData();
        });
    </script>
@endsection
