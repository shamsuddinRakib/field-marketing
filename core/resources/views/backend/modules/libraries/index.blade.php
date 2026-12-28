@extends('backend.layouts.master')

@section('meta')
    <title>Libraries</title>
@endsection

@section('content')
    <style>
        .library-filters-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            transition: all 0.2s ease-in-out;
        }
        #libraryFiltersBox .select2-container {
            width: 100% !important;
        }
        #libraryFiltersBox .select2-container .select2-selection--single {
            height: 38px !important;
            border: 1px solid #d1d5db !important;
            border-radius: 6px !important;
            background-color: #ffffff !important;
            display: flex !important;
            align-items: center !important;
            padding-left: 10px !important;
            padding-right: 28px !important;
            transition: all 0.15s ease-in-out !important;
        }
        #libraryFiltersBox .select2-container .select2-selection--single .select2-selection__rendered {
            line-height: 36px !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            font-size: 13px !important;
            color: #374151 !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
        }
        #libraryFiltersBox .select2-container .select2-selection--single .select2-selection__arrow {
            height: 36px !important;
            right: 6px !important;
            top: 1px !important;
        }
        #libraryFiltersBox .select2-container .select2-selection--single .select2-selection__clear {
            position: absolute !important;
            right: 22px !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            font-size: 14px !important;
            color: #94a3b8 !important;
            cursor: pointer !important;
            line-height: 1 !important;
        }
        #libraryFiltersBox .select2-container .select2-selection--single .select2-selection__clear:hover {
            color: #dc2626 !important;
        }
        #libraryFiltersBox .select2-container--default.select2-container--focus .select2-selection--single,
        #libraryFiltersBox .select2-container--default.select2-container--open .select2-selection--single {
            border-color: #487fff !important;
            box-shadow: 0 0 0 3px rgba(72, 127, 255, 0.15) !important;
            outline: 0 !important;
        }
        .library-reset-btn {
            height: 38px !important;
            font-size: 13px !important;
            font-weight: 600 !important;
            border: 1px solid #fca5a5 !important;
            color: #ef4444 !important;
            background-color: #fff5f5 !important;
            transition: all 0.2s ease-in-out !important;
        }
        .library-reset-btn:hover {
            background-color: #ef4444 !important;
            border-color: #ef4444 !important;
            color: #ffffff !important;
            box-shadow: 0 4px 10px rgba(239, 68, 68, 0.25) !important;
            transform: translateY(-1px);
        }
        .library-reset-btn:active {
            transform: translateY(0);
        }
    </style>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Library List</h6>
            <p class="m-0">Manage Libraries</p>
        </div>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="{{ route('backend.dashboard') }}" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon> Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">Libraries</li>
        </ul>
    </div>

    <div class="card basic-data-table">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="card-title mb-0">Library List</h5>
            <div class="actions-bar d-flex align-items-center gap-2 flex-wrap">
                <div class="search-set me-2">
                    <div id="tableSearch" class="search-input"></div>
                </div>
                <ul class="table-top-head list-unstyled d-flex align-items-center gap-2 mb-0">
                    @include('backend.include.buttons')
                </ul>
                @if (auth()->user()->canDo('library.libraries.store') ||
                        auth()->user()->canDo('institution.institutions.store') ||
                        auth()->user()->isSuper())
                    <button type="button"
                        class="btn btn-outline-success btn-sm px-12 py-8 radius-8 d-flex align-items-center gap-2 AjaxModal"
                        data-ajax-modal="{{ route('library.libraries.importModal') }}" data-size="lg">
                        <iconify-icon icon="lucide:file-spreadsheet" class="text-xl"></iconify-icon>Import Excel
                    </button>
                    <button type="button"
                        class="btn btn-primary btn-sm px-12 py-8 radius-8 d-flex align-items-center gap-2 AjaxModal"
                        data-ajax-modal="{{ Route::has('library.libraries.createModal') ? route('library.libraries.createModal') : '#' }}"
                        data-size="lg" data-onload="LibrariesIndex.onLoad" data-onsuccess="LibrariesIndex.onSaved">
                        <iconify-icon icon="ic:baseline-plus" class="text-xl"></iconify-icon>Add Library
                    </button>
                @endif
            </div>
        </div>
        <div class="card-body">
            <table class="table bordered-table table-scroll mb-0 AjaxDataTable" id="librariesTable" data-bulk-delete-url="{{ route('library.libraries.bulkDestroy') }}" style="width:100%">
                <thead>
                    <tr>
                        <th style="width:60px">
                            <div class="form-check style-check d-flex align-items-center">
                                <input class="form-check-input" type="checkbox" id="select-all">
                                <label class="form-check-label">S.L</label>
                            </div>
                        </th>
                        <th>Library Name <span class="text-danger">*</span></th>
                        <th>Owner Name</th>
                        <th>Library Type</th>
                        {{-- <th>Library Code</th>
                        <th>Email</th> --}}
                        <th>Phone <span class="text-danger">*</span></th>
                        <th>Upazila</th>
                        <th>District</th>
                        <th>Division</th>
                        <th>Address</th>
                        <th>Rating</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>

            <!-- Column Quick Filters Row (Positioned below Table, above Pagination) -->
            <div id="libraryFiltersBox" class="library-filters-card p-16 radius-8 bg-neutral-50 border border-neutral-200 mt-16 mb-12">
                <div class="d-flex align-items-center justify-content-between mb-12">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center w-28-px h-28-px bg-warning-500 text-primary-600 radius-6">
                            <iconify-icon icon="solar:filter-bold-duotone" class="text-base"></iconify-icon>
                        </span>
                        <span class="fw-semibold text-sm text-neutral-800">Quick Column Filters</span>
                        <span class="badge bg-primary-50 text-primary-600 border border-primary-200 text-xs px-8 py-2 radius-4 d-none" id="activeLibraryFilterBadge">
                            <span id="activeLibraryFilterCount">0</span> Filter Active
                        </span>
                    </div>
                    <span class="text-secondary-light text-xs d-none d-sm-inline-block">Filter directly by table columns</span>
                </div>
                <div class="row g-2 g-md-3 align-items-end">
                    <div class="col-xl-3 col-lg-3 col-md-4 col-sm-6">
                        <label class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:map-point-wave-bold-duotone" class="text-primary-600 text-sm"></iconify-icon>
                            Upazila
                        </label>
                        <select class="form-select form-select-sm library-col-filter library-select2-filter"
                            id="filterLibraryUpazila"
                            data-col="upazila" data-placeholder="Filter Upazila...">
                            <option value="">All Upazilas</option>
                            @if (isset($upazilas))
                                @foreach ($upazilas as $upz)
                                    @php
                                        $distName = $upz->upazila_district?->district_name ?? '';
                                        $divId    = $upz->upazila_district?->district_division_id ?? '';
                                    @endphp
                                    <option value="{{ $upz->id }}"
                                        data-upazila-id="{{ $upz->id }}"
                                        data-upazila-name="{{ $upz->upazila_name }}"
                                        data-district-id="{{ $upz->upazila_district_id }}"
                                        data-district-name="{{ $distName }}"
                                        data-division-id="{{ $divId }}">
                                        {{ $upz->upazila_name }}@if (!empty($distName)) ({{ $distName }})@endif
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="col-xl-3 col-lg-3 col-md-4 col-sm-6">
                        <label class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:city-bold-duotone" class="text-primary-600 text-sm"></iconify-icon>
                            District
                        </label>
                        <select class="form-select form-select-sm library-col-filter library-select2-filter"
                            id="filterLibraryDistrict"
                            data-col="district" data-placeholder="Filter District...">
                            <option value="">All Districts</option>
                            @if (isset($districts))
                                @foreach ($districts as $dist)
                                    <option value="{{ $dist->district_id }}"
                                        data-district-id="{{ $dist->district_id }}"
                                        data-district-name="{{ $dist->district_name }}"
                                        data-division-id="{{ $dist->district_division_id }}">
                                        {{ $dist->district_name }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-4 col-sm-6">
                        <label class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:global-bold-duotone" class="text-primary-600 text-sm"></iconify-icon>
                            Division
                        </label>
                        <select class="form-select form-select-sm library-col-filter library-select2-filter"
                            id="filterLibraryDivision"
                            data-col="division" data-placeholder="Filter Division...">
                            <option value="">All Divisions</option>
                            @if (isset($divisions))
                                @foreach ($divisions as $div)
                                    <option value="{{ $div->id }}"
                                        data-division-id="{{ $div->id }}"
                                        data-division-name="{{ $div->name }}">{{ $div->name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-4 col-sm-6">
                        <label class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:shop-bold-duotone" class="text-primary-600 text-sm"></iconify-icon>
                            Library Type
                        </label>
                        <select class="form-select form-select-sm library-col-filter library-select2-filter"
                            id="filterLibraryType"
                            data-col="lib_type" data-placeholder="All Types">
                            <option value="">All Types</option>
                            <option value="wholesaler">Wholesaler</option>
                            <option value="retailer">Retailer</option>
                            <option value="agent">Agent</option>
                        </select>
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-4 col-sm-6">
                        <label class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:check-circle-bold-duotone" class="text-primary-600 text-sm"></iconify-icon>
                            Status
                        </label>
                        <select class="form-select form-select-sm library-col-filter library-select2-filter"
                            id="filterLibraryStatus"
                            data-col="status" data-placeholder="All Status">
                            <option value="">All Status</option>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-4 col-sm-6">
                        <label class="form-label d-none d-md-block text-xs text-transparent mb-1">Action</label>
                        <button type="button" class="btn btn-outline-danger btn-sm radius-6 w-100 d-inline-flex align-items-center justify-content-center gap-2 library-reset-btn" id="btnResetLibraryFilters" title="Clear all column filters">
                            <iconify-icon icon="solar:restart-bold" class="text-base"></iconify-icon>
                            <span class="fw-semibold text-xs">Reset Filters</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        var DATATABLE_URL =
            "{{ Route::has('library.libraries.list.ajax') ? route('library.libraries.list.ajax') : url('library/libraries/list') }}";

        window.LibrariesIndex = {
            onLoad: function($modal) {
                $modal.find('form').each(function() {
                    const $form = $(this);
                    const $division = $form.find('[name="division_id"]');
                    const $district = $form.find('[name="district_id"]');
                    const $upazila = $form.find('.js-upazila-select');
                    const isDivisionSelect = $division.is('select');
                    const isDistrictSelect = $district.is('select');
                    let syncing = false;

                    let $allDistrictOptions = null;
                    if (isDistrictSelect) {
                        $allDistrictOptions = $district.find('option').clone();
                    }

                    function filterDistricts() {
                        if (!isDistrictSelect || !$allDistrictOptions) return;
                        const divVal = String($division.val() || '');
                        const curVal = String($district.val() || '');
                        $district.empty().append($allDistrictOptions.clone());
                        if (divVal !== '') {
                            $district.find('option').each(function() {
                                const $opt = $(this);
                                const optVal = String($opt.attr('value') || '');
                                if (optVal === '' || optVal === curVal) return;
                                if (String($opt.data('division-id') || '') !== divVal) $opt
                                    .remove();
                            });
                        }
                        $district.val(curVal);
                    }

                    function setDivisionAndDistrict(districtId, divisionId, districtName, divisionName) {
                        const dId = districtId ? String(districtId) : '';
                        const vId = divisionId ? String(divisionId) : '';
                        syncing = true;
                        try {
                            if (isDistrictSelect) {
                                if (dId && !$district.find('option[value="' + dId + '"]').length &&
                                    $allDistrictOptions) {
                                    const $missing = $allDistrictOptions.filter('option[value="' + dId +
                                        '"]');
                                    if ($missing.length) $district.append($missing.clone());
                                }
                                $district.val(dId);
                            } else {
                                $form.find('[name="district_id"]').val(dId);
                                $form.find('[name="district_name"]').val(districtName || '');
                            }
                            if (isDivisionSelect) {
                                $division.val(vId);
                                filterDistricts();
                                if (isDistrictSelect && dId) $district.val(dId);
                            } else {
                                $form.find('[name="division_id"]').val(vId);
                                $form.find('[name="division_name"]').val(divisionName || '');
                            }
                        } finally {
                            syncing = false;
                        }
                    }

                    if (isDivisionSelect) {
                        $division.off('change.library').on('change.library', function() {
                            if (syncing) return;
                            const divVal = String($division.val() || '');
                            if (isDistrictSelect) {
                                const selDiv = String($district.find('option:selected').data(
                                    'division-id') || '');
                                if ($district.val() && divVal !== '' && selDiv !== '' && selDiv !==
                                    divVal) {
                                    $district.val('');
                                }
                                filterDistricts();
                            }
                            if ($upazila.val() && $district.val() === '') {
                                $upazila.val(null).trigger('change');
                            }
                        });
                        filterDistricts();
                    }

                    if (isDistrictSelect) {
                        $district.off('change.library').on('change.library', function() {
                            if (syncing) return;
                            const $sel = $district.find('option:selected');
                            const divId = $sel.data('division-id');
                            if (isDivisionSelect && divId !== undefined && divId !== '') {
                                syncing = true;
                                try {
                                    $division.val(String(divId));
                                } finally {
                                    syncing = false;
                                }
                            }
                            if ($upazila.val()) {
                                $upazila.val(null).trigger('change');
                            }
                        });
                    }

                    $upazila.each(function() {
                        const $select = $(this);
                        if ($select.hasClass('select2-hidden-accessible')) return;
                        $select.select2({
                            dropdownParent: $modal,
                            width: '100%',
                            placeholder: 'Select upazila',
                            allowClear: true,
                            ajax: {
                                url: "{{ Route::has('library.libraries.upazilas.select2') ? route('library.libraries.upazilas.select2') : (Route::has('institution.institutions.upazilas.select2') ? route('institution.institutions.upazilas.select2') : url('library/libraries/upazilas-select2')) }}",
                                dataType: 'json',
                                delay: 200,
                                data: params => ({
                                    q: params.term || ''
                                }),
                                processResults: data => data
                            }
                        }).on('select2:select', function(e) {
                            const item = e.params.data || {};
                            setDivisionAndDistrict(item.district_id, item.division_id, item
                                .district_name, item.division_name);
                        }).on('select2:clear select2:unselect', function() {
                            if (!isDistrictSelect) $form.find(
                                '[name="district_id"], [name="district_name"]').val('');
                            if (!isDivisionSelect) $form.find(
                                '[name="division_id"], [name="division_name"]').val('');
                        });
                    });
                });
            },
            onSaved: function(res) {
                $('.AjaxDataTable').DataTable().ajax.reload(null, false);
                if (window.Swal) Swal.fire({
                    icon: 'success',
                    title: 'Saved',
                    text: res?.msg || 'Saved',
                    timer: 1000,
                    showConfirmButton: false
                });
            }
        };

        $(document).on('click', '.btn-library-delete', function(e) {
            e.preventDefault();
            const url = $(this).data('url');
            const remove = function() {
                $.ajax({
                        url: url,
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            _method: 'DELETE',
                            _token: '{{ csrf_token() }}'
                        }
                    })
                    .done(function(res) {
                        $('.AjaxDataTable').DataTable().ajax.reload(null, false);
                        if (window.Swal) Swal.fire({
                            icon: 'success',
                            title: 'Deleted',
                            text: res?.msg || 'Deleted',
                            timer: 1000,
                            showConfirmButton: false
                        });
                    }).fail(function() {
                        if (window.Swal) Swal.fire({
                            icon: 'error',
                            title: 'Failed',
                            text: 'Delete failed'
                        });
                    });
            };
            if (window.Swal) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Delete library?',
                    text: 'This action cannot be undone.',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete',
                    confirmButtonColor: '#d33'
                }).then(function(result) {
                    if (result.isConfirmed) remove();
                });
            } else if (confirm('Delete this library?')) remove();
        });

        // =========================================================================
        // COLUMN-WISE QUICK FILTERS (Positioned below table, above pagination)
        // =========================================================================
        function positionLibraryFilters() {
            const $box = $('#libraryFiltersBox');
            const $dtBottom = $('#librariesTable_wrapper .dt-bottom');
            if ($dtBottom.length && $box.length) {
                if (!$box.next().is($dtBottom)) {
                    $box.insertBefore($dtBottom);
                }
            }
        }

        function updateLibraryFilterBadge() {
            let activeCount = 0;
            $('.library-col-filter').each(function() {
                if (($(this).val() || '').trim() !== '') {
                    activeCount++;
                }
            });
            const $badge = $('#activeLibraryFilterBadge');
            const $count = $('#activeLibraryFilterCount');
            if (activeCount > 0) {
                $count.text(activeCount);
                $badge.removeClass('d-none');
            } else {
                $badge.addClass('d-none');
            }
        }

        $(document).on('init.dt draw.dt', function() {
            positionLibraryFilters();
        });

        function initLibraryQuickFilters() {
            $('.library-select2-filter').each(function() {
                const $sel = $(this);
                if ($sel.hasClass('select2-hidden-accessible')) return;
                const ph = $sel.data('placeholder') || 'Select...';
                $sel.select2({
                    width: '100%',
                    placeholder: ph,
                    allowClear: true
                });
            });
        }

        $(document).ready(function() {
            positionLibraryFilters();
            setTimeout(positionLibraryFilters, 150);
            initLibraryQuickFilters();
        });

        $('.AjaxDataTable').on('preXhr.dt', function(e, settings, data) {
            const $upzOpt  = $('.library-col-filter[data-col="upazila"]').find('option:selected');
            const $distOpt = $('.library-col-filter[data-col="district"]').find('option:selected');
            const $divOpt  = $('.library-col-filter[data-col="division"]').find('option:selected');

            data.filter_upazila_id  = ($('.library-col-filter[data-col="upazila"]').val() || '').trim();
            data.filter_upazila     = String($upzOpt.data('upazila-name') || '').trim();
            data.filter_district_id = ($('.library-col-filter[data-col="district"]').val() || '').trim();
            data.filter_district    = String($distOpt.data('district-name') || '').trim();
            data.filter_division_id = ($('.library-col-filter[data-col="division"]').val() || '').trim();
            data.filter_division    = String($divOpt.data('division-name') || '').trim();
            data.filter_lib_type    = ($('.library-col-filter[data-col="lib_type"]').val() || '').trim();
            data.filter_status      = ($('.library-col-filter[data-col="status"]').val() || '').trim();
        });

        let libraryFilterTimer;
        let isLibraryFilterSyncing = false;

        function filterLibraryUpazilaOptions(distId, divId) {
            const $upzSelect = $('.library-select2-filter[data-col="upazila"]');
            $upzSelect.find('option').each(function() {
                const val = $(this).val();
                if (!val) {
                    $(this).prop('disabled', false);
                    return;
                }
                const optDistId = String($(this).data('district-id') || '');
                const optDivId  = String($(this).data('division-id') || '');
                const allow = distId
                    ? optDistId === String(distId)
                    : (divId ? optDivId === String(divId) : true);
                $(this).prop('disabled', !allow);
            });
        }

        // 1. Upazila-First Cascading: Selecting Upazila auto-populates District & Division
        $(document).on('change', '.library-select2-filter[data-col="upazila"]', function() {
            if (isLibraryFilterSyncing) return;
            const $upzOpt     = $(this).find('option:selected');
            const upzVal      = ($(this).val() || '').trim();
            const distId      = String($upzOpt.data('district-id') || '');
            const divId       = String($upzOpt.data('division-id') || '');
            const $distSelect = $('.library-select2-filter[data-col="district"]');
            const $divSelect  = $('.library-select2-filter[data-col="division"]');

            if (upzVal && distId) {
                isLibraryFilterSyncing = true;
                $distSelect.find('option').prop('disabled', false);

                if (String($distSelect.val() || '') !== distId) {
                    $distSelect.val(distId).trigger('change.select2');
                }
                if (divId && String($divSelect.val() || '') !== divId) {
                    $divSelect.val(divId).trigger('change.select2');
                }
                filterLibraryUpazilaOptions(distId, divId);

                isLibraryFilterSyncing = false;
            }
        });

        // 2. Cascading District -> Upazila filter + Auto-sync Division
        $(document).on('change', '.library-select2-filter[data-col="district"]', function() {
            if (isLibraryFilterSyncing) return;
            const $distOpt   = $(this).find('option:selected');
            const distId     = ($(this).val() || '').trim();
            const divId      = String($distOpt.data('division-id') || '');
            const $upzSelect = $('.library-select2-filter[data-col="upazila"]');
            const $divSelect = $('.library-select2-filter[data-col="division"]');

            isLibraryFilterSyncing = true;

            if (distId && divId && String($divSelect.val() || '') !== divId) {
                $divSelect.val(divId).trigger('change.select2');
            }

            const activeDivId = distId ? divId : String($divSelect.val() || '');
            filterLibraryUpazilaOptions(distId, activeDivId);

            const currentUpzDistId = String($upzSelect.find('option:selected').data('district-id') || '');
            if (distId && currentUpzDistId && currentUpzDistId !== distId) {
                $upzSelect.val('').trigger('change.select2');
            } else {
                $upzSelect.trigger('change.select2');
            }

            isLibraryFilterSyncing = false;
        });

        // 3. Cascading Division -> District & Upazila filter
        $(document).on('change', '.library-select2-filter[data-col="division"]', function() {
            if (isLibraryFilterSyncing) return;
            const divId       = ($(this).val() || '').trim();
            const $distSelect = $('.library-select2-filter[data-col="district"]');
            const $upzSelect  = $('.library-select2-filter[data-col="upazila"]');

            isLibraryFilterSyncing = true;

            $distSelect.find('option').each(function() {
                const optDivId = String($(this).data('division-id') || '');
                if (!$(this).val() || !divId || optDivId === divId) {
                    $(this).prop('disabled', false);
                } else {
                    $(this).prop('disabled', true);
                }
            });

            if ($distSelect.find('option:selected').prop('disabled')) {
                $distSelect.val('').trigger('change.select2');
            } else {
                $distSelect.trigger('change.select2');
            }

            const activeDistId = String($distSelect.val() || '');
            filterLibraryUpazilaOptions(activeDistId, divId);

            if ($upzSelect.find('option:selected').prop('disabled')) {
                $upzSelect.val('').trigger('change.select2');
            } else {
                $upzSelect.trigger('change.select2');
            }

            isLibraryFilterSyncing = false;
        });

        $(document).on('change', '.library-select2-filter', function() {
            setTimeout(updateLibraryFilterBadge, 0);
            clearTimeout(libraryFilterTimer);
            libraryFilterTimer = setTimeout(function() {
                updateLibraryFilterBadge();
                $('.AjaxDataTable').DataTable().ajax.reload();
            }, 120);
        });

        // 4. Clear all column filters
        $(document).on('click', '#btnResetLibraryFilters', function(e) {
            e.preventDefault();
            isLibraryFilterSyncing = true;
            $('.library-select2-filter').each(function() {
                $(this).find('option').prop('disabled', false);
                $(this).val('').trigger('change.select2');
            });
            isLibraryFilterSyncing = false;
            updateLibraryFilterBadge();
            $('.AjaxDataTable').DataTable().ajax.reload();
        });
    </script>
@endsection
