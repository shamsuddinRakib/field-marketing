@extends('backend.layouts.master')

@section('meta')
    <title>Cost Per Visit Report</title>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Cost Per Visit Report</h6>
            <p class="text-muted m-0">Analyze MR visit counts by institution type and posted expenses.</p>
        </div>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="{{ route('backend.dashboard') }}" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                    Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">Cost Per Visit</li>
        </ul>
    </div>

    <form id="costPerResultForm" action="{{ route('cost-per-result.submit') }}" method="POST">
        @csrf
        <div class="card radius-12 mb-24">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <h5 class="card-title mb-0">Report Filters</h5>
                <span class="badge bg-primary-50 text-primary-600 text-xs px-12 py-6 radius-6" id="cprDateRangeBadge">
                    {{ $startDate }} to {{ $endDate }}
                </span>
            </div>
            <div class="card-body">
                <div class="row g-2 align-items-end">
                    <div class="col-lg-2 col-md-6">
                        <label for="user" class="form-label text-sm mb-6">Representative (Optional)</label>
                        <select class="form-control form-control-sm js-s2-ajax" name="user_id" id="user"
                            data-url="{{ route('marketing-representative.marketing-representatives.select2') }}"
                            data-placeholder="All Representatives">
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label for="assign_inst_type" class="form-label text-sm mb-6">Institution Type</label>
                        <select id="assign_inst_type" name="assign_inst_type" class="form-select form-select-sm radius-8">
                            <option value="all">All Types</option>
                            @foreach ($types as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-4">
                        <label for="period" class="form-label text-sm mb-6">Period</label>
                        <select id="period" name="period" class="form-select form-select-sm radius-8">
                            <option value="this_month" selected>This Month</option>
                            <option value="today">Today (Single Date)</option>
                            <option value="last_month">Last Month</option>
                            <option value="custom">Custom Date / Range</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-4">
                        <label for="start_date" class="form-label text-sm mb-6">Start Date</label>
                        <input id="start_date" name="start_date" type="date"
                            class="form-control form-control-sm radius-8" value="{{ $startDate }}" required>
                    </div>
                    <div class="col-lg-2 col-md-4">
                        <label for="end_date" class="form-label text-sm mb-6">End Date</label>
                        <input id="end_date" name="end_date" type="date" class="form-control form-control-sm radius-8"
                            value="{{ $endDate }}" required>
                    </div>
                    <div class="col-lg-2 col-md-12 d-flex align-items-end gap-2">
                        <button type="submit"
                            class="btn btn-primary btn-sm flex-fill px-10 py-8 radius-8 d-flex align-items-center justify-content-center gap-1"
                            id="costPerResultSubmit">
                            <iconify-icon icon="solar:magnifer-outline" class="text-base"></iconify-icon>
                            <span>Filter</span>
                        </button>
                        <button type="button"
                            class="btn btn-outline-secondary btn-sm px-12 py-8 radius-8"
                            id="costPerResultReset">
                            Reset
                        </button>
                    </div>
                    <div class="col-12">
                        <div id="costPerResultError" class="text-danger text-sm" role="alert" aria-live="polite"></div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 mb-24">
        <div class="col">
            <div class="card shadow-none border bg-gradient-start-1 h-100">
                <div class="card-body p-20 d-flex flex-column justify-content-between">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1" id="totalVisitLabel">Total Visits</p>
                            <h5 class="mb-0 fw-bold" id="totalVisit">—</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-cyan rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:map-point-wave-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Approved visits (excluding Library)
                    </p>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card shadow-none border bg-gradient-start-5 h-100">
                <div class="card-body p-20 d-flex flex-column justify-content-between">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-8">
                        <p class="fw-medium text-primary-light mb-0">Visit Breakdown</p>
                        <div
                            class="w-44-px h-44-px bg-primary-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:layers-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-1 text-xs" id="typeBreakdownBadges"></div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card shadow-none border bg-gradient-start-2 h-100">
                <div class="card-body p-20 d-flex flex-column justify-content-between">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Posted Expense</p>
                            <h5 class="mb-0 fw-bold text-nowrap" id="totalExpense">—</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-purple rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:wallet-money-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Approved posted expenses
                    </p>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card shadow-none border bg-gradient-start-3 h-100">
                <div class="card-body p-20 d-flex flex-column justify-content-between">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">CPV (Cost Per Visit)</p>
                            <h5 class="mb-0 fw-bold text-nowrap" id="costPerResult">—</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-warning-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:chart-2-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Posted Expense ÷ Unique Institution
                    </p>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card shadow-none border bg-gradient-start-4 h-100">
                <div class="card-body p-20 d-flex flex-column justify-content-between">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">CPD (Cost Per Data)</p>
                            <h5 class="mb-0 fw-bold text-success-main text-nowrap" id="costPerData">—</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-success-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:database-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Posted Expense ÷ Unique Teacher
                    </p>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card shadow-none border bg-gradient-start-1 h-100">
                <div class="card-body p-20 d-flex flex-column justify-content-between">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1" id="allocatedLabel">Type Allocated Cost</p>
                            <h5 class="mb-0 fw-bold text-nowrap" id="allocatedExpense">—</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-info rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:calculator-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Selected Type Visits × Cost/Visit
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="card radius-12">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="card-title mb-0">MR-wise Cost Per Visit Breakdown</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table bordered-table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th style="width: 55px;">S.L</th>
                            <th>Representative</th>
                            <th class="text-center">School</th>
                            <th class="text-center">College</th>
                            <th class="text-center">Coaching</th>
                            <th class="text-center">Batch</th>
                            <th class="text-center">Raw.Ins</th>
                            <th class="text-center">U.Ins</th>
                            <th class="text-center">Unique Teacher</th>
                            <th class="text-center">Raw Teacher</th>
                            <th class="text-center">Library</th>
                            <th class="text-center">All Visits</th>
                            <th class="text-end">Posted Expense</th>
                            <th class="text-end">CPV</th>
                            <th class="text-end">CPD</th>
                            <th class="text-end">Type Allocated Cost</th>
                        </tr>
                    </thead>
                    <tbody id="cprTableBody">
                        <tr>
                            <td colspan="16" class="text-center text-muted py-24">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        (function() {
            window.S2 && window.S2.auto && window.S2.auto();

            const $form = $('#costPerResultForm');
            const $period = $('#period');
            const $start = $('#start_date');
            const $end = $('#end_date');

            function formatNum(v) {
                return Number(v || 0).toLocaleString(undefined, {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function syncPresetDates() {
                const now = new Date();
                const yyyy = now.getFullYear();
                const mm = now.getMonth();
                const pad = n => String(n).padStart(2, '0');
                const fmt = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;

                const p = $period.val();
                if (p === 'today') {
                    const t = fmt(now);
                    $start.val(t);
                    $end.val(t);
                } else if (p === 'this_month') {
                    $start.val(fmt(new Date(yyyy, mm, 1)));
                    $end.val(fmt(new Date(yyyy, mm + 1, 0)));
                } else if (p === 'last_month') {
                    $start.val(fmt(new Date(yyyy, mm - 1, 1)));
                    $end.val(fmt(new Date(yyyy, mm, 0)));
                }
            }

            $period.on('change', function() {
                if ($(this).val() !== 'custom') {
                    syncPresetDates();
                    loadCostPerVisit();
                }
            });

            $start.add($end).on('change', function() {
                $period.val('custom');
            });

            $('#assign_inst_type, #user').on('change', function() {
                loadCostPerVisit();
            });

            function loadCostPerVisit() {
                $('#costPerResultError').text('');

                $.ajax({
                    url: $form.attr('action'),
                    type: 'POST',
                    data: $form.serialize(),
                    success: function(res) {
                        $('#cprDateRangeBadge').text(`${res.start_date} to ${res.end_date}`);
                        $('#totalVisitLabel').text(res.selected_type === 'all' ?
                            'Total Visits (Excluding-> Library)' : `${res.selected_type_label} Visits`);
                        $('#totalVisit').text(res.total_visit ?? 0);
                        $('#totalExpense').text(formatNum(res.total_expense) + ' BDT');
                        $('#costPerResult').text(formatNum(res.cpv ?? res.cost_per_result) + ' BDT');
                        $('#costPerData').text(formatNum(res.cpd) + ' BDT');
                        $('#allocatedLabel').text(res.selected_type === 'all' ? 'Total Posted Cost' :
                            `${res.selected_type_label} Allocated Cost`);
                        $('#allocatedExpense').text(formatNum(res.allocated_expense) + ' BDT');

                        const tb = res.type_breakdown || {};
                        $('#typeBreakdownBadges').html(`
                            <span class="badge bg-primary-50 text-primary-600">Raw Teacher: ${tb.teacher || 0}</span>
                            <span class="badge bg-success-100 text-success-600">Unique Teacher: ${tb.unique_teacher || 0}</span>
                            <span class="badge bg-primary-50 text-primary-600">Raw.Ins: ${res.raw_institution_visits ?? 0}</span>
                            <span class="badge bg-warning-focus text-warning-main">U.Ins: ${res.unique_institution_visits ?? 0}</span>
                            <span class="badge bg-purple-focus text-purple-main bg-neutral-100 text-dark">Library: ${tb.library || 0}</span>
                            <span class="badge bg-info-focus text-info-main">School: ${tb.school || 0}</span>
                            <span class="badge bg-info-focus text-info-main">College: ${tb.college || 0}</span>
                            <span class="badge bg-warning-focus text-warning-main">Coaching: ${tb.coaching || 0}</span>
                            <span class="badge bg-success-focus text-success-main">Batch: ${tb.batch || 0}</span>
                        `);

                        const rows = res.rows || [];
                        if (!rows.length) {
                            $('#cprTableBody').html(
                                '<tr><td colspan="16" class="text-center text-muted py-24">No visits or posted expenses found for the selected filter.</td></tr>'
                                );
                            return;
                        }

                        const html = rows.map((row, idx) => {
                            const emp = row.employee_id ?
                                `<div class="text-xs text-muted">${escapeHtml(row.employee_id)}</div>` :
                                '';
                            return `
                                <tr>
                                    <td>${idx + 1}</td>
                                    <td>
                                        <div class="fw-semibold text-dark">${escapeHtml(row.mr_name)}</div>
                                        ${emp}
                                    </td>
                                    <td class="text-center">${row.school_visits}</td>
                                    <td class="text-center">${row.college_visits}</td>
                                    <td class="text-center">${row.coaching_visits}</td>
                                    <td class="text-center">${row.batch_visits}</td>
                                    <td class="text-center fw-medium text-primary">${row.raw_institution_visits ?? 0}</td>
                                    <td class="text-center fw-semibold text-warning">${row.unique_institution_visits ?? 0}</td>
                                    <td class="text-center fw-semibold text-success">${row.unique_teacher_visits ?? 0}</td>
                                    <td class="text-center fw-medium text-primary">${row.teacher_visits}</td>
                                    <td class="text-center fw-medium text-info">${row.library_visits}</td>
                                    <td class="text-center fw-semibold">${row.total_visits}</td>
                                    <td class="text-end">${formatNum(row.total_expense)}</td>
                                    <td class="text-end fw-semibold text-primary">${formatNum(row.cost_per_visit)}</td>
                                    <td class="text-end fw-semibold text-lilac-600">${formatNum(row.cost_per_data)}</td>
                                    <td class="text-end fw-semibold text-success">${formatNum(row.allocated_expense)}</td>
                                </tr>
                            `;
                        }).join('');
                        $('#cprTableBody').html(html);
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON?.message || 'Failed to generate report.';
                        $('#costPerResultError').text(msg);
                    }
                });
            }

            $form.on('submit', function(e) {
                e.preventDefault();
                loadCostPerVisit();
            });

            $('#costPerResultReset').on('click', function() {
                $('#user').val(null).trigger('change');
                $('#assign_inst_type').val('all');
                $('#period').val('this_month');
                syncPresetDates();
                loadCostPerVisit();
            });

            syncPresetDates();
            loadCostPerVisit();
        })();
    </script>
@endsection
