@extends('backend.layouts.master')

@section('meta')
    <title>Leaderboard Report | {{ config('app.name', 'Field Marketing') }}</title>
    <style>
        #leaderboardFilterForm .select2-container {
            width: 100% !important;
        }

        #leaderboardFilterForm .select2-container--default .select2-selection--single {
            height: 40px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            display: flex;
            align-items: center;
        }

        #leaderboardFilterForm .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px;
            padding-left: 12px;
            padding-right: 30px;
        }

        #leaderboardFilterForm .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 38px;
        }

        .lb-kpi-card {
            border-radius: 14px;
            border: 1px solid #e5e7eb;
            overflow: hidden;
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .lb-kpi-card .min-w-0 {
            min-width: 0 !important;
            flex: 1 1 auto;
            overflow: hidden;
        }

        .lb-kpi-card .text-truncate {
            display: block;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .lb-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(15, 23, 42, .06);
        }

        .lb-nav-tabs .nav-link {
            border-radius: 10px;
            padding: 8px 18px;
            font-weight: 600;
            color: #475569;
            background: #f1f5f9;
            border: 1px solid transparent;
            transition: all .18s ease;
        }

        .lb-nav-tabs .nav-link.active {
            background: #2563eb;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(37, 99, 235, .25);
        }

        .lb-rank-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 38px;
            height: 28px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 12px;
        }

        .lb-rank-1 {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            color: #92400e;
            border: 1px solid #f59e0b;
        }

        .lb-rank-2 {
            background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
            color: #334155;
            border: 1px solid #94a3b8;
        }

        .lb-rank-3 {
            background: linear-gradient(135deg, #ffedd5, #fed7aa);
            color: #9a3412;
            border: 1px solid #fb923c;
        }
    </style>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-1">Leaderboard Report</h6>
            <p class="text-sm text-secondary-light mb-0">
                Top performing Schools, Colleges, Coaching/Batch, Libraries, and Teachers ranked by visits, specimens, or
                spot sales.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2 d-print-none">
            <a href="{{ route('report.specimen-visits.index') }}"
                class="btn btn-outline-secondary btn-sm px-12 py-8 radius-8 d-inline-flex align-items-center gap-1">
                <iconify-icon icon="solar:document-text-outline" class="text-lg"></iconify-icon>
                Specimen Visit Report
            </a>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="card mb-24 d-print-none">
        <div class="card-body">
            <form id="leaderboardFilterForm" onsubmit="return false;">
                @csrf
                <input type="hidden" name="tab" id="lbTabInput" value="institutions">
                <div class="row g-3 align-items-end">
                    <div class="col-xl-2 col-lg-4 col-md-6">
                        <label class="form-label fw-medium mb-1">Quarter / Period</label>
                        <select id="lbPeriodSelect" name="period" class="form-select">
                            <option value="current_quarter" selected>Current Quarter ({{ $currentYear }}
                                Q{{ $currentQuarter }})</option>
                            <option value="last_quarter">Last Quarter</option>
                            <option value="q1">Q1 (Jan – Mar)</option>
                            <option value="q2">Q2 (Apr – Jun)</option>
                            <option value="q3">Q3 (Jul – Sep)</option>
                            <option value="q4">Q4 (Oct – Dec)</option>
                            <option value="this_month">This Month</option>
                            <option value="last_month">Last Month</option>
                            <option value="today">Today</option>
                            <option value="all_time">All Time</option>
                            <option value="custom">Custom Date Range</option>
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-2 col-md-6 d-none" id="lbYearWrap">
                        <label class="form-label fw-medium mb-1">Year</label>
                        <select id="lbYearSelect" name="year" class="form-select">
                            @foreach ($years as $yr)
                                <option value="{{ $yr }}" @selected((int) $yr === (int) $currentYear)>{{ $yr }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-none lb-custom-date">
                        <label class="form-label fw-medium mb-1">Start Date</label>
                        <input type="date" id="lbStartDate" name="start_date" class="form-control"
                            value="{{ now()->firstOfQuarter()->toDateString() }}">
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-none lb-custom-date">
                        <label class="form-label fw-medium mb-1">End Date</label>
                        <input type="date" id="lbEndDate" name="end_date" class="form-control"
                            value="{{ now()->lastOfQuarter()->toDateString() }}">
                    </div>

                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label class="form-label fw-medium mb-1">Representative</label>
                        <select id="lbUserId" name="user_id" class="form-select js-s2-ajax"
                            data-url="{{ route('marketing-representative.marketing-representatives.select2') }}"
                            data-placeholder="All Representatives" data-allow-clear="true">
                            <option value="">All Representatives</option>
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-4" id="lbTypeFilterWrap">
                        <label class="form-label fw-medium mb-1" id="lbTypeLabel">Institution Type</label>
                        <select id="lbTypeSelect" name="type" class="form-select">
                            <option value="all">All Types</option>
                            <option value="school">School</option>
                            <option value="college">College</option>
                            <option value="coaching">Coaching</option>
                            <option value="batch">Batch</option>
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-4">
                        <label class="form-label fw-medium mb-1">Sort By</label>
                        <select id="lbSortSelect" name="sort_by" class="form-select">
                            <option value="visits" selected>Most Visits</option>
                            <option value="sale">Highest Spot Sale</option>
                            <option value="specimen">Most Specimen Copies</option>
                        </select>
                    </div>

                    <div class="col-xl-1 col-lg-2 col-md-4">
                        <label class="form-label fw-medium mb-1">Show</label>
                        <select id="lbLimitSelect" name="limit" class="form-select">
                            <option value="10">Top 10</option>
                            <option value="20" selected>Top 20</option>
                            <option value="50">Top 50</option>
                            <option value="all">All</option>
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-6 d-flex gap-2">
                        <button type="button" id="btnLbApply"
                            class="btn btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-1">
                            <iconify-icon icon="solar:filter-outline"></iconify-icon> Apply
                        </button>
                        <button type="button" id="btnLbReset" class="btn btn-light border px-12">Reset</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Top #1 Highlight Cards --}}
    <div class="row gy-4 mb-24">
        <div class="col-xxl-3 col-md-6">
            <div class="card lb-kpi-card h-100 bg-white">
                <div class="card-body p-20">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div class="min-w-0">
                            <span class="badge bg-primary-50 text-primary-600 text-xs mb-8">Top #1 School</span>
                            <h6 class="fw-semibold mb-4 text-truncate" id="topSchoolName">—</h6>
                            <p class="text-xs text-secondary-light mb-0" id="topSchoolMeta">No data</p>
                        </div>
                        <span
                            class="w-48-px h-48-px radius-12 d-inline-flex justify-content-center align-items-center bg-primary-100 text-primary-600 flex-shrink-0">
                            <iconify-icon icon="solar:buildings-2-bold-duotone" class="text-2xl"></iconify-icon>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xxl-3 col-md-6">
            <div class="card lb-kpi-card h-100 bg-white">
                <div class="card-body p-20">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div class="min-w-0">
                            <span class="badge bg-info-focus text-info-main text-xs mb-8">Top #1 College</span>
                            <h6 class="fw-semibold mb-4 text-truncate" id="topCollegeName">—</h6>
                            <p class="text-xs text-secondary-light mb-0" id="topCollegeMeta">No data</p>
                        </div>
                        <span
                            class="w-48-px h-48-px radius-12 d-inline-flex justify-content-center align-items-center bg-info-focus text-info-main flex-shrink-0">
                            <iconify-icon icon="solar:square-academic-cap-bold-duotone" class="text-2xl"></iconify-icon>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xxl-3 col-md-6">
            <div class="card lb-kpi-card h-100 bg-white">
                <div class="card-body p-20">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div class="min-w-0">
                            <span class="badge bg-warning-focus text-warning-main text-xs mb-8">Top #1 Library</span>
                            <h6 class="fw-semibold mb-4 text-truncate" id="topLibraryName">—</h6>
                            <p class="text-xs text-secondary-light mb-0" id="topLibraryMeta">No data</p>
                        </div>
                        <span
                            class="w-48-px h-48-px radius-12 d-inline-flex justify-content-center align-items-center bg-warning-focus text-warning-600 flex-shrink-0">
                            <iconify-icon icon="solar:book-bookmark-bold-duotone" class="text-2xl"></iconify-icon>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xxl-3 col-md-6">
            <div class="card lb-kpi-card h-100 bg-white">
                <div class="card-body p-20">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div class="min-w-0">
                            <span class="badge bg-success-focus text-success-main text-xs mb-8">Top #1 Teacher</span>
                            <h6 class="fw-semibold mb-4 text-truncate" id="topTeacherName">—</h6>
                            <p class="text-xs text-secondary-light mb-0" id="topTeacherMeta">No data</p>
                        </div>
                        <span
                            class="w-48-px h-48-px radius-12 d-inline-flex justify-content-center align-items-center bg-success-100 text-success-600 flex-shrink-0">
                            <iconify-icon icon="solar:user-check-rounded-bold-duotone" class="text-2xl"></iconify-icon>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Leaderboard Table Card --}}
    <div class="card basic-data-table">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex flex-wrap align-items-center gap-3">
                <ul class="nav lb-nav-tabs gap-2" id="leaderboardTabs" role="tablist">
                    <li class="nav-item">
                        <button type="button" class="nav-link active d-inline-flex align-items-center gap-1"
                            data-tab="institutions">
                            <iconify-icon icon="solar:buildings-2-outline"></iconify-icon> Institutions
                        </button>
                    </li>
                    <li class="nav-item">
                        <button type="button" class="nav-link d-inline-flex align-items-center gap-1"
                            data-tab="libraries">
                            <iconify-icon icon="solar:book-2-outline"></iconify-icon> Libraries
                        </button>
                    </li>
                    <li class="nav-item">
                        <button type="button" class="nav-link d-inline-flex align-items-center gap-1"
                            data-tab="teachers">
                            <iconify-icon icon="solar:users-group-rounded-outline"></iconify-icon> Teachers
                        </button>
                    </li>
                </ul>
                <span id="lbPeriodBadge" class="badge bg-primary-50 text-primary-600 fw-medium px-10 py-6">
                    {{ $currentYear }} Q{{ $currentQuarter }}
                </span>
            </div>

            <div class="d-flex align-items-center gap-2 d-print-none flex-wrap">
                <select id="lbPerPage" class="form-select form-select-sm" style="width: 90px;">
                    <option value="10" selected>10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="all">All</option>
                </select>
                <input type="text" id="lbSearchInput" class="form-control form-control-sm" style="width: 210px;"
                    placeholder="Search name, location...">
                <button type="button" id="btnLbExportCsv"
                    class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="mdi:file-excel-outline" class="text-lg"></iconify-icon> Export CSV
                </button>
                <button type="button" id="btnLbPrint"
                    class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="solar:printer-outline" class="text-lg"></iconify-icon> Print
                </button>
            </div>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table bordered-table table-hover mb-0 align-middle">
                    <thead id="lbTableHead"></thead>
                    <tbody id="lbTableBody">
                        <tr>
                            <td colspan="9" class="text-center text-muted py-24">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-16 d-print-none"
                id="lbPaginationBar">
                <div class="text-xs text-muted" id="lbPageInfo"></div>
                <div class="d-flex gap-1 flex-wrap" id="lbPageButtons"></div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        (function() {
            window.S2 && window.S2.auto && window.S2.auto();

            const dataUrl = "{{ route('report.leaderboard.list') }}";
            let lbCurrentPage = 1;
            let lbCurrentTab = 'institutions';
            const $form = $('#leaderboardFilterForm');
            const $tabInput = $('#lbTabInput');
            const $typeWrap = $('#lbTypeFilterWrap');
            const $typeLabel = $('#lbTypeLabel');
            const $typeSelect = $('#lbTypeSelect');
            const $periodSelect = $('#lbPeriodSelect');
            let currentRows = [];

            const TYPE_OPTIONS = {
                institutions: [{
                        val: 'all',
                        text: 'All Types'
                    },
                    {
                        val: 'school',
                        text: 'School'
                    },
                    {
                        val: 'college',
                        text: 'College'
                    },
                    {
                        val: 'coaching',
                        text: 'Coaching'
                    },
                    {
                        val: 'batch',
                        text: 'Batch'
                    }
                ],
                libraries: [{
                        val: 'all',
                        text: 'All Types'
                    },
                    {
                        val: 'wholesaler',
                        text: 'Wholesaler'
                    },
                    {
                        val: 'retailer',
                        text: 'Retailer'
                    },
                    {
                        val: 'agent',
                        text: 'Agent'
                    }
                ]
            };

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function formatMoney(v) {
                return Number(v || 0).toLocaleString(undefined, {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            function rankBadge(rank) {
                if (rank === 1) return '<span class="lb-rank-pill lb-rank-1">#1</span>';
                if (rank === 2) return '<span class="lb-rank-pill lb-rank-2">#2</span>';
                if (rank === 3) return '<span class="lb-rank-pill lb-rank-3">#3</span>';
                return `<span class="fw-semibold text-muted">#${rank}</span>`;
            }

            function syncTypeDropdown(tab) {
                if (tab === 'teachers') {
                    $typeWrap.addClass('d-none');
                    $typeSelect.html('<option value="all">All</option>');
                    return;
                }
                $typeWrap.removeClass('d-none');
                $typeLabel.text(tab === 'libraries' ? 'Library Type' : 'Institution Type');
                const opts = TYPE_OPTIONS[tab] || [];
                $typeSelect.html(opts.map(o => `<option value="${o.val}">${o.text}</option>`).join(''));
            }

            function updateHighlights(h) {
                const renderMeta = (item, extra) => {
                    if (!item) return 'No visits or sales found';
                    return `${item.total_visits} Visits • ${item.specimen_qty} Books • ${formatMoney(item.spot_sale_total)} BDT${extra ? ' • ' + extra : ''}`;
                };
                $('#topSchoolName').text(h.top_school?.name || '—');
                $('#topSchoolMeta').text(renderMeta(h.top_school, h.top_school?.location));

                $('#topCollegeName').text(h.top_college?.name || '—');
                $('#topCollegeMeta').text(renderMeta(h.top_college, h.top_college?.location));

                $('#topLibraryName').text(h.top_library?.name || '—');
                $('#topLibraryMeta').text(renderMeta(h.top_library, h.top_library?.sub_type));

                $('#topTeacherName').text(h.top_teacher?.name || '—');
                $('#topTeacherMeta').text(renderMeta(h.top_teacher, h.top_teacher?.institution_name));
            }

            function renderTable(tab, rows) {
                const $head = $('#lbTableHead');
                const $body = $('#lbTableBody');

                if (tab === 'institutions') {
                    $head.html(`
                        <tr>
                            <th style="width: 75px;">Rank</th>
                            <th>Institution</th>
                            <th>Type</th>
                            <th>Location</th>
                            <th class="text-center">Unique Teachers</th>
                            <th class="text-center">Total Visits</th>
                            <th class="text-center">Specimen Copies</th>
                            <th class="text-end">Spot Sale (BDT)</th>
                            <th class="text-center">Last Visit</th>
                        </tr>
                    `);
                } else if (tab === 'libraries') {
                    $head.html(`
                        <tr>
                            <th style="width: 75px;">Rank</th>
                            <th>Library</th>
                            <th>Type</th>
                            <th>Phone</th>
                            <th>Location</th>
                            <th class="text-center">Total Visits</th>
                            <th class="text-center">Specimen Copies</th>
                            <th class="text-end">Spot Sale (BDT)</th>
                            <th class="text-center">Last Visit</th>
                        </tr>
                    `);
                } else {
                    $head.html(`
                        <tr>
                            <th style="width: 75px;">Rank</th>
                            <th>Teacher</th>
                            <th>Institution</th>
                            <th>Phone</th>
                            <th>Location</th>
                            <th class="text-center">Total Visits</th>
                            <th class="text-center">Specimen Copies</th>
                            <th class="text-end">Spot Sale (BDT)</th>
                            <th class="text-center">Last Visit</th>
                        </tr>
                    `);
                }

                if (!rows || !rows.length) {
                    $body.html(
                        '<tr><td colspan="9" class="text-center text-muted py-24">No records found for the selected filter.</td></tr>'
                        );
                    $('#lbPageInfo').text('');
                    $('#lbPageButtons').html('');
                    return;
                }

                const perPageVal = $('#lbPerPage').val() || '10';
                const perPage = perPageVal === 'all' ? Math.max(1, rows.length) : parseInt(perPageVal, 10);
                const totalPages = Math.max(1, Math.ceil(rows.length / perPage));
                if (lbCurrentPage > totalPages) lbCurrentPage = totalPages;

                const startIdx = (lbCurrentPage - 1) * perPage;
                const pageRows = rows.slice(startIdx, startIdx + perPage);

                $('#lbPageInfo').text(
                    `Showing ${startIdx + 1} to ${startIdx + pageRows.length} of ${rows.length} entries`
                );

                let pageBtns = '';
                for (let p = 1; p <= totalPages; p++) {
                    const cls = p === lbCurrentPage ? 'btn-primary' : 'btn-outline-secondary';
                    pageBtns += `<button type="button" class="btn btn-sm ${cls} lb-page-btn" data-page="${p}">${p}</button>`;
                }
                $('#lbPageButtons').html(pageBtns);

                $body.html(pageRows.map(r => {
                    if (tab === 'institutions') {
                        return `
                            <tr>
                                <td>${rankBadge(r.rank)}</td>
                                <td class="fw-semibold text-dark">${escapeHtml(r.name)}</td>
                                <td><span class="badge bg-primary-50 text-primary-600">${escapeHtml(r.sub_type)}</span></td>
                                <td class="text-muted text-sm">${escapeHtml(r.location)}</td>
                                <td class="text-center">${r.unique_teachers}</td>
                                <td class="text-center fw-semibold">${r.total_visits}</td>
                                <td class="text-center">${r.specimen_qty}</td>
                                <td class="text-end fw-semibold text-success">${formatMoney(r.spot_sale_total)}</td>
                                <td class="text-center text-xs text-muted">${escapeHtml(r.last_visit_date)}</td>
                            </tr>
                        `;
                    }
                    if (tab === 'libraries') {
                        return `
                            <tr>
                                <td>${rankBadge(r.rank)}</td>
                                <td class="fw-semibold text-dark">${escapeHtml(r.name)}</td>
                                <td><span class="badge bg-info-focus text-info-main">${escapeHtml(r.sub_type)}</span></td>
                                <td class="text-sm">${escapeHtml(r.phone)}</td>
                                <td class="text-muted text-sm">${escapeHtml(r.location)}</td>
                                <td class="text-center fw-semibold">${r.total_visits}</td>
                                <td class="text-center">${r.specimen_qty}</td>
                                <td class="text-end fw-semibold text-success">${formatMoney(r.spot_sale_total)}</td>
                                <td class="text-center text-xs text-muted">${escapeHtml(r.last_visit_date)}</td>
                            </tr>
                        `;
                    }
                    return `
                        <tr>
                            <td>${rankBadge(r.rank)}</td>
                            <td class="fw-semibold text-dark">${escapeHtml(r.name)}</td>
                            <td class="text-sm">${escapeHtml(r.institution_name)}</td>
                            <td class="text-sm">${escapeHtml(r.phone)}</td>
                            <td class="text-muted text-sm">${escapeHtml(r.location)}</td>
                            <td class="text-center fw-semibold">${r.total_visits}</td>
                            <td class="text-center">${r.specimen_qty}</td>
                            <td class="text-end fw-semibold text-success">${formatMoney(r.spot_sale_total)}</td>
                            <td class="text-center text-xs text-muted">${escapeHtml(r.last_visit_date)}</td>
                        </tr>
                    `;
                }).join(''));
            }

            function loadLeaderboard() {
                const payload = $form.serializeArray();
                payload.push({
                    name: 'search',
                    value: $('#lbSearchInput').val() || ''
                });

                $.ajax({
                    url: dataUrl,
                    type: 'POST',
                    data: payload,
                    success: function(res) {
                        if (!res || !res.ok) return;
                        currentRows = res.rows || [];
                        lbCurrentTab = res.tab || 'institutions';
                        lbCurrentPage = 1;
                        $('#lbPeriodBadge').text(res.period_label || 'All Time');
                        updateHighlights(res.highlights || {});
                        renderTable(lbCurrentTab, currentRows);
                    }
                });
            }

            $('#lbPerPage').on('change', function() {
                lbCurrentPage = 1;
                renderTable(lbCurrentTab, currentRows);
            });

            $(document).on('click', '.lb-page-btn', function() {
                lbCurrentPage = parseInt($(this).data('page'), 10) || 1;
                renderTable(lbCurrentTab, currentRows);
            });

            $('#btnLbPrint').on('click', function() {
                if (!window.ReportPrint) return;
                const periodLabel = $('#lbPeriodBadge').text() || 'All Time';
                const tabTitles = {
                    institutions: 'Leaderboard Report — Top Institutions',
                    libraries: 'Leaderboard Report — Top Libraries',
                    teachers: 'Leaderboard Report — Top Teachers'
                };

                let columns = [];
                let rowsToPrint = [];

                if (lbCurrentTab === 'institutions') {
                    columns = ['Rank', 'Institution', 'Type', 'Location', 'Unique Teachers', 'Total Visits', 'Specimen Copies', 'Spot Sale (BDT)', 'Last Visit'];
                    rowsToPrint = currentRows.map(r => [
                        { text: '#' + r.rank, align: 'center', className: 'fw-bold' },
                        { text: r.name, align: 'left', className: 'fw-bold' },
                        { text: r.sub_type || '—', align: 'center' },
                        { text: r.location || '—', align: 'left' },
                        { text: r.unique_teachers || 0, align: 'center' },
                        { text: r.total_visits || 0, align: 'center', className: 'fw-bold' },
                        { text: r.specimen_qty || 0, align: 'center' },
                        { text: formatMoney(r.spot_sale_total), align: 'right', className: 'fw-bold' },
                        { text: r.last_visit_date || '—', align: 'center' }
                    ]);
                } else if (lbCurrentTab === 'libraries') {
                    columns = ['Rank', 'Library', 'Type', 'Phone', 'Location', 'Total Visits', 'Specimen Copies', 'Spot Sale (BDT)', 'Last Visit'];
                    rowsToPrint = currentRows.map(r => [
                        { text: '#' + r.rank, align: 'center', className: 'fw-bold' },
                        { text: r.name, align: 'left', className: 'fw-bold' },
                        { text: r.sub_type || '—', align: 'center' },
                        { text: r.phone || '—', align: 'center' },
                        { text: r.location || '—', align: 'left' },
                        { text: r.total_visits || 0, align: 'center', className: 'fw-bold' },
                        { text: r.specimen_qty || 0, align: 'center' },
                        { text: formatMoney(r.spot_sale_total), align: 'right', className: 'fw-bold' },
                        { text: r.last_visit_date || '—', align: 'center' }
                    ]);
                } else {
                    columns = ['Rank', 'Teacher', 'Institution', 'Phone', 'Location', 'Total Visits', 'Specimen Copies', 'Spot Sale (BDT)', 'Last Visit'];
                    rowsToPrint = currentRows.map(r => [
                        { text: '#' + r.rank, align: 'center', className: 'fw-bold' },
                        { text: r.name, align: 'left', className: 'fw-bold' },
                        { text: r.institution_name || '—', align: 'left' },
                        { text: r.phone || '—', align: 'center' },
                        { text: r.location || '—', align: 'left' },
                        { text: r.total_visits || 0, align: 'center', className: 'fw-bold' },
                        { text: r.specimen_qty || 0, align: 'center' },
                        { text: formatMoney(r.spot_sale_total), align: 'right', className: 'fw-bold' },
                        { text: r.last_visit_date || '—', align: 'center' }
                    ]);
                }

                window.ReportPrint.print({
                    title: tabTitles[lbCurrentTab] || 'Leaderboard Report',
                    subtitle: `Period: ${periodLabel} | Sort By: ${$('#lbSortSelect option:selected').text()}`,
                    orientation: 'landscape',
                    columns: columns,
                    rows: rowsToPrint
                });
            });

            $('#leaderboardTabs').on('click', 'button[data-tab]', function() {
                const tab = $(this).data('tab');
                $('#leaderboardTabs button').removeClass('active');
                $(this).addClass('active');
                $tabInput.val(tab);
                syncTypeDropdown(tab);
                loadLeaderboard();
            });

            $periodSelect.on('change', function() {
                const val = $(this).val();
                $('#lbYearWrap').toggleClass('d-none', !['q1', 'q2', 'q3', 'q4'].includes(val));
                $('.lb-custom-date').toggleClass('d-none', val !== 'custom');
                if (val !== 'custom') loadLeaderboard();
            });

            $('#lbYearSelect, #lbTypeSelect, #lbSortSelect, #lbUserId, #lbLimitSelect').on('change', loadLeaderboard);
            $('#btnLbApply').on('click', loadLeaderboard);

            $('#btnLbReset').on('click', function() {
                $periodSelect.val('current_quarter').trigger('change');
                $('#lbUserId').val('').trigger('change');
                $('#lbSortSelect').val('visits');
                $('#lbLimitSelect').val('20');
                $('#lbSearchInput').val('');
                syncTypeDropdown($tabInput.val());
                loadLeaderboard();
            });

            let searchTimer;
            $('#lbSearchInput').on('input', function() {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(loadLeaderboard, 250);
            });

            $('#btnLbExportCsv').on('click', function() {
                if (!currentRows.length) return;
                const tab = $tabInput.val();
                const headers = tab === 'institutions' ?
                    ['Rank', 'Institution', 'Type', 'Location', 'Unique Teachers', 'Total Visits',
                        'Specimen Copies', 'Spot Sale (BDT)', 'Last Visit'
                    ] :
                    (tab === 'libraries' ?
                        ['Rank', 'Library', 'Type', 'Phone', 'Location', 'Total Visits', 'Specimen Copies',
                            'Spot Sale (BDT)', 'Last Visit'
                        ] :
                        ['Rank', 'Teacher', 'Institution', 'Phone', 'Location', 'Total Visits',
                            'Specimen Copies', 'Spot Sale (BDT)', 'Last Visit'
                        ]);

                const csvRows = [headers.join(',')];
                currentRows.forEach(r => {
                    const cols = tab === 'institutions' ?
                        [r.rank, r.name, r.sub_type, r.location, r.unique_teachers, r.total_visits, r
                            .specimen_qty, r.spot_sale_total, r.last_visit_date
                        ] :
                        (tab === 'libraries' ?
                            [r.rank, r.name, r.sub_type, r.phone, r.location, r.total_visits, r
                                .specimen_qty, r.spot_sale_total, r.last_visit_date
                            ] :
                            [r.rank, r.name, r.institution_name, r.phone, r.location, r.total_visits, r
                                .specimen_qty, r.spot_sale_total, r.last_visit_date
                            ]);
                    csvRows.push(cols.map(v => `"${String(v ?? '').replace(/"/g, '""')}"`).join(','));
                });

                const blob = new Blob(["\uFEFF" + csvRows.join("\n")], {
                    type: 'text/csv;charset=utf-8;'
                });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `leaderboard-${tab}.csv`;
                a.click();
                URL.revokeObjectURL(url);
            });

            syncTypeDropdown('institutions');
            loadLeaderboard();
        })();
    </script>
@endsection
