@extends('backend.layouts.master')

@section('meta')
    <title>Teachers</title>
@endsection

@section('content')
    <style>
        .teacher-filters-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            transition: all 0.2s ease-in-out;
        }

        #teacherFiltersBox .select2-container {
            width: 100% !important;
        }

        #teacherFiltersBox .select2-container .select2-selection--single {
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

        #teacherFiltersBox .select2-container .select2-selection--single .select2-selection__rendered {
            line-height: 36px !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            font-size: 13px !important;
            color: #374151 !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
        }

        #teacherFiltersBox .select2-container .select2-selection--single .select2-selection__arrow {
            height: 36px !important;
            right: 6px !important;
            top: 1px !important;
        }

        #teacherFiltersBox .select2-container .select2-selection--single .select2-selection__clear {
            position: absolute !important;
            right: 22px !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            font-size: 14px !important;
            color: #94a3b8 !important;
            cursor: pointer !important;
            line-height: 1 !important;
        }

        #teacherFiltersBox .select2-container .select2-selection--single .select2-selection__clear:hover {
            color: #dc2626 !important;
        }

        #teacherFiltersBox .select2-container--default.select2-container--focus .select2-selection--single,
        #teacherFiltersBox .select2-container--default.select2-container--open .select2-selection--single {
            border-color: #487fff !important;
            box-shadow: 0 0 0 3px rgba(72, 127, 255, 0.15) !important;
            outline: 0 !important;
        }

        .teacher-reset-btn {
            height: 38px !important;
            font-size: 13px !important;
            font-weight: 600 !important;
            border: 1px solid #fca5a5 !important;
            color: #ef4444 !important;
            background-color: #fff5f5 !important;
            transition: all 0.2s ease-in-out !important;
        }

        .teacher-reset-btn:hover {
            background-color: #ef4444 !important;
            border-color: #ef4444 !important;
            color: #ffffff !important;
            box-shadow: 0 4px 10px rgba(239, 68, 68, 0.25) !important;
            transform: translateY(-1px);
        }

        .teacher-reset-btn:active {
            transform: translateY(0);
        }
    </style>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Teacher List</h6>
            <p class="m-0">Manage Teachers</p>
        </div>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="{{ route('backend.dashboard') }}" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon> Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">Teachers</li>
        </ul>
    </div>

    <div class="card basic-data-table">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="card-title mb-0">Teacher List</h5>
            <div class="actions-bar d-flex align-items-center gap-2 flex-wrap">
                <div class="search-set me-2">
                    <div id="tableSearch" class="search-input"></div>
                </div>
                <ul class="table-top-head list-unstyled d-flex align-items-center gap-2 mb-0">
                    @include('backend.include.buttons')
                </ul>
                @if (auth()->user()->canDo('teacher.teachers.store') || auth()->user()->isSuper())
                    <button type="button"
                        class="btn btn-outline-success btn-sm px-12 py-8 radius-8 d-flex align-items-center gap-2 AjaxModal"
                        data-ajax-modal="{{ route('teacher.teachers.importModal') }}" data-size="lg">
                        <iconify-icon icon="lucide:file-spreadsheet" class="text-xl"></iconify-icon>Import Excel
                    </button>
                    <button type="button"
                        class="btn btn-primary btn-sm px-12 py-8 radius-8 d-flex align-items-center gap-2 AjaxModal"
                        data-ajax-modal="{{ Route::has('teacher.teachers.createModal') ? route('teacher.teachers.createModal') : '#' }}"
                        data-size="xl" data-onload="TeachersIndex.onLoad" data-onsuccess="TeachersIndex.onSaved">
                        <iconify-icon icon="ic:baseline-plus" class="text-xl"></iconify-icon>Add Teacher
                    </button>
                @endif
            </div>
        </div>
        <div class="card-body">
            <table class="table bordered-table table-scroll mb-0 AjaxDataTable" id="teachersTable"
                data-bulk-delete-url="{{ route('teacher.teachers.bulkDestroy') }}" style="width:100%">
                <thead>
                    <tr>
                        <th style="width:60px">
                            <div class="form-check style-check d-flex align-items-center">
                                <input class="form-check-input" type="checkbox" id="select-all">
                                <label class="form-check-label">S.L</label>
                            </div>
                        </th>
                        <th>Teacher Name</th>
                        <th>Phone</th>
                        <th>Institution</th>
                        <th>Designation</th>
                        <th>Department</th>
                        <th>Subject</th>
                        <th>Class</th>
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
            <div id="teacherFiltersBox"
                class="teacher-filters-card p-16 radius-8 bg-neutral-50 border border-neutral-200 mt-16 mb-12">
                <div class="d-flex align-items-center justify-content-between mb-12">
                    <div class="d-flex align-items-center gap-2">
                        <span
                            class="d-inline-flex align-items-center justify-content-center w-28-px h-28-px bg-warning-500 text-primary-600 radius-6">
                            <iconify-icon icon="solar:filter-bold-duotone" class="text-base"></iconify-icon>
                        </span>
                        <span class="fw-semibold text-sm text-neutral-800">Quick Column Filters</span>
                        <span
                            class="badge bg-primary-50 text-primary-600 border border-primary-200 text-xs px-8 py-2 radius-4 d-none"
                            id="activeFilterBadge">
                            <span id="activeFilterCount">0</span> Filter Active
                        </span>
                    </div>
                    <span class="text-secondary-light text-xs d-none d-sm-inline-block">Filter directly by table
                        columns</span>
                </div>
                <div class="row g-2 g-md-3 align-items-end">
                    <div class="col-xl-2 col-lg-2 col-md-4 col-sm-6">
                        <label class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:book-bookmark-bold-duotone"
                                class="text-primary-600 text-sm"></iconify-icon>
                            Subject
                        </label>
                        <select class="form-select form-select-sm teacher-col-filter teacher-select2-filter"
                            data-col="subject" data-placeholder="Filter Subject...">
                            <option value="">All Subjects</option>
                            @if (isset($subjects))
                                @foreach ($subjects as $subj)
                                    <option value="{{ $subj->subject_name }}">{{ $subj->subject_name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-4 col-sm-6">
                        <label class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:diploma-bold-duotone" class="text-primary-600 text-sm"></iconify-icon>
                            Class
                        </label>
                        <select class="form-select form-select-sm teacher-col-filter teacher-select2-filter"
                            data-col="class" data-placeholder="Filter Class...">
                            <option value="">All Classes</option>
                            @if (isset($classes))
                                @foreach ($classes as $cls)
                                    <option value="{{ $cls->name }}">{{ $cls->name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-4 col-sm-6">
                        <label class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:map-point-wave-bold-duotone"
                                class="text-primary-600 text-sm"></iconify-icon>
                            Upazila
                        </label>
                        <select class="form-select form-select-sm teacher-col-filter teacher-select2-filter"
                            id="filterTeacherUpazila" data-col="upazila" data-placeholder="Filter Upazila...">
                            <option value="">All Upazilas</option>
                            @if (isset($upazilas))
                                @foreach ($upazilas as $upz)
                                    @php
                                        $distName = $upz->upazila_district?->district_name ?? '';
                                        $divId = $upz->upazila_district?->district_division_id ?? '';
                                    @endphp
                                    <option value="{{ $upz->id }}" data-upazila-id="{{ $upz->id }}"
                                        data-upazila-name="{{ $upz->upazila_name }}"
                                        data-district-id="{{ $upz->upazila_district_id }}"
                                        data-district-name="{{ $distName }}" data-division-id="{{ $divId }}">
                                        {{ $upz->upazila_name }}@if (!empty($distName))
                                            ({{ $distName }})
                                        @endif
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-4 col-sm-6">
                        <label class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:city-bold-duotone" class="text-primary-600 text-sm"></iconify-icon>
                            District
                        </label>
                        <select class="form-select form-select-sm teacher-col-filter teacher-select2-filter"
                            id="filterTeacherDistrict" data-col="district" data-placeholder="Filter District...">
                            <option value="">All Districts</option>
                            @if (isset($districts))
                                @foreach ($districts as $dist)
                                    <option value="{{ $dist->district_id }}" data-district-id="{{ $dist->district_id }}"
                                        data-district-name="{{ $dist->district_name }}"
                                        data-division-id="{{ $dist->district_division_id }}">
                                        {{ $dist->district_name }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-4 col-sm-6">
                        <label
                            class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:global-bold-duotone"
                                class="text-primary-600 text-sm"></iconify-icon>
                            Division
                        </label>
                        <select class="form-select form-select-sm teacher-col-filter teacher-select2-filter"
                            id="filterTeacherDivision" data-col="division" data-placeholder="Filter Division...">
                            <option value="">All Divisions</option>
                            @if (isset($divisions))
                                @foreach ($divisions as $div)
                                    <option value="{{ $div->id }}" data-division-id="{{ $div->id }}"
                                        data-division-name="{{ $div->name }}">{{ $div->name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-4 col-sm-6">
                        <label class="form-label d-none d-md-block text-xs text-transparent mb-1">Action</label>
                        <button type="button"
                            class="btn btn-outline-danger btn-sm radius-6 w-100 d-inline-flex align-items-center justify-content-center gap-2 teacher-reset-btn"
                            id="btnResetTableFilters" title="Clear all column filters">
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
            "{{ Route::has('teacher.teachers.list.ajax') ? route('teacher.teachers.list.ajax') : url('teacher/teachers/list') }}";

        window.TeachersIndex = {
            onLoad: function($modal) {
                $modal.find('.js-institution-select').each(function() {
                    const $select = $(this);
                    if ($select.hasClass('select2-hidden-accessible')) return;
                    $select.select2({
                        dropdownParent: $modal,
                        width: '100%',
                        placeholder: 'Select institution',
                        allowClear: true,
                        ajax: {
                            url: "{{ Route::has('teacher.teachers.institutions.select2') ? route('teacher.teachers.institutions.select2') : (Route::has('institution.institutions.select2') ? route('institution.institutions.select2') : url('institution/institutions/select2')) }}",
                            dataType: 'json',
                            delay: 200,
                            data: params => ({
                                q: params.term || ''
                            }),
                            processResults: data => data
                        }
                    }).on('select2:select', function(e) {
                        const data = e.params.data;
                        if (data) {
                            $modal.find('#teacher_upazila_display').val(data.upazila_name || '');
                            $modal.find('#teacher_district_display').val(data.district_name || '');
                            $modal.find('#teacher_division_display').val(data.division_name || '');
                            $modal.find('#teacher_upazila_id').val(data.upazila_id || '');
                            $modal.find('#teacher_district_id').val(data.district_id || '');
                            $modal.find('#teacher_division_id').val(data.division_id || '');

                            const $addr = $modal.find('textarea[name="address"]');
                            if (!$addr.val() && data.address) {
                                $addr.val(data.address);
                            }
                        }
                    }).on('select2:clear', function() {
                        $modal.find('#teacher_upazila_display').val('');
                        $modal.find('#teacher_district_display').val('');
                        $modal.find('#teacher_division_display').val('');
                        $modal.find('#teacher_upazila_id').val('');
                        $modal.find('#teacher_district_id').val('');
                        $modal.find('#teacher_division_id').val('');
                    });
                });
                $modal.find('.js-department-select').each(function() {
                    const $select = $(this);
                    if ($select.hasClass('select2-hidden-accessible')) return;
                    const placeholder = $select.data('placeholder') || 'Select Department';
                    $select.select2({
                        dropdownParent: $modal,
                        width: '100%',
                        placeholder: placeholder,
                        allowClear: true,
                        ajax: {
                            url: "{{ Route::has('department.select2') ? route('department.select2') : url('department/department/select2') }}",
                            dataType: 'json',
                            delay: 200,
                            data: params => ({
                                q: params.term || ''
                            }),
                            processResults: data => data
                        }
                    });
                });
                $modal.find('.js-subject-select').each(function() {
                    const $select = $(this);
                    if ($select.hasClass('select2-hidden-accessible')) return;
                    const placeholder = $select.data('placeholder') || 'Select Subject(s)';
                    $select.select2({
                        dropdownParent: $modal,
                        width: '100%',
                        placeholder: placeholder,
                        allowClear: true,
                        tags: false
                    });
                });
                $modal.find('.js-class-select').each(function() {
                    const $select = $(this);
                    if ($select.hasClass('select2-hidden-accessible')) return;
                    const placeholder = $select.data('placeholder') || 'Select Class(es)';
                    $select.select2({
                        dropdownParent: $modal,
                        width: '100%',
                        placeholder: placeholder,
                        allowClear: true,
                        tags: false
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

        // Quick Add Institution Modal from inside Teacher Modals
        $(document).on('click', '.js-quick-add-institution', function(e) {
            e.preventDefault();
            const $triggerBtn = $(this);
            const origBtnHtml = $triggerBtn.html();
            const $parentContainer = $triggerBtn.closest('.modal, #AjaxModal, #teacherImportContainer');
            const $targetSelect = $parentContainer.find('.js-institution-select').first();

            const $secModal = $('#secondaryAjaxModal');
            const $content = $secModal.find('.modal-content');

            // Visual indicator on trigger button while fetching form
            $triggerBtn.prop('disabled', true).html(
                '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Loading...'
            );

            $.ajax({
                url: "{{ route('institution.institutions.createModal') }}",
                type: 'GET'
            }).done(function(html) {
                $triggerBtn.prop('disabled', false).html(origBtnHtml);
                $content.html(html);
                $secModal.modal('show');

                // Bind Upazila select2 in secondary modal
                const $upazilaSelect = $secModal.find('.js-upazila-select');
                if ($upazilaSelect.length) {
                    $upazilaSelect.select2({
                        dropdownParent: $secModal,
                        width: '100%',
                        placeholder: 'Select Upazila',
                        allowClear: true,
                        ajax: {
                            url: "{{ route('institution.institutions.upazilas.select2') }}",
                            dataType: 'json',
                            delay: 200,
                            data: params => ({
                                q: params.term || ''
                            }),
                            processResults: data => data
                        }
                    }).on('select2:select', function(evt) {
                        const d = evt.params.data;
                        $secModal.find('#district_name').val(d.district_name || '');
                        $secModal.find('#district_id').val(d.district_id || '');
                        $secModal.find('#division_name').val(d.division_name || '');
                        $secModal.find('#division_id').val(d.division_id || '');
                    }).on('select2:clear', function() {
                        $secModal.find('#district_name, #district_id, #division_name, #division_id')
                            .val('');
                    });
                }

                // Intercept form submit inside secondary modal
                $secModal.find('form').off('submit.quickAdd').on('submit.quickAdd', function(subEvt) {
                    subEvt.preventDefault();
                    const $form = $(this);
                    const $submitBtn = $form.find('[type="submit"]').prop('disabled', true);
                    $form.find('.invalid-feedback.d-block').hide().text('');
                    $form.find('.is-invalid').removeClass('is-invalid');

                    $.ajax({
                        url: $form.attr('action'),
                        type: 'POST',
                        data: new FormData(this),
                        processData: false,
                        contentType: false,
                        dataType: 'json'
                    }).done(function(res) {
                        if (res && res.ok) {
                            $secModal.modal('hide');
                            const instText = (res.institution_name || $form.find(
                                '#institution_name').val() || 'Institution') + (res
                                .code ? ` (${res.code})` : '');
                            const newOption = new Option(instText, res.id, true, true);
                            $targetSelect.append(newOption).trigger('change');

                            // Automatically populate location into teacher modal
                            const upzName = $secModal.find('#upazila_id option:selected')
                                .text() || $secModal.find(
                                    '.js-upazila-select option:selected').text() || '';
                            const distName = $secModal.find('#district_name').val() || '';
                            const divName = $secModal.find('#division_name').val() || '';
                            const upzId = $secModal.find('#upazila_id').val() || $secModal
                                .find('.js-upazila-select').val() || '';
                            const distId = $secModal.find('#district_id').val() || '';
                            const divId = $secModal.find('#division_id').val() || '';
                            const addr = $secModal.find('[name="address"]').val() || '';

                            $parentContainer.find('#teacher_upazila_display').val(upzName);
                            $parentContainer.find('#teacher_district_display').val(
                                distName);
                            $parentContainer.find('#teacher_division_display').val(divName);
                            $parentContainer.find('#teacher_upazila_id').val(upzId);
                            $parentContainer.find('#teacher_district_id').val(distId);
                            $parentContainer.find('#teacher_division_id').val(divId);
                            const $addrField = $parentContainer.find(
                                'textarea[name="address"]');
                            if (!$addrField.val() && addr) {
                                $addrField.val(addr);
                            }

                            if (window.Swal) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Institution Added!',
                                    text: `${instText} has been created and selected.`,
                                    timer: 1500,
                                    showConfirmButton: false
                                });
                            }
                        } else {
                            alert(res?.msg || 'Could not save institution.');
                            $submitBtn.prop('disabled', false);
                        }
                    }).fail(function(xhr) {
                        $submitBtn.prop('disabled', false);
                        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON
                            .errors) {
                            const errors = xhr.responseJSON.errors;
                            Object.keys(errors).forEach(key => {
                                const $errDiv = $form.find(`.${key}-error`);
                                if ($errDiv.length) {
                                    $errDiv.text(errors[key][0]).show();
                                }
                                $form.find(`[name="${key}"]`).addClass(
                                    'is-invalid');
                            });
                        } else {
                            alert('Save failed: ' + (xhr.responseJSON?.message || xhr
                                .statusText));
                        }
                    });
                });
            }).fail(function() {
                $triggerBtn.prop('disabled', false).html(origBtnHtml);
                if (window.Swal) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to load institution form.'
                    });
                } else {
                    alert('Failed to load institution form.');
                }
            });
        });

        // Fix nested Bootstrap 5 modal stacking & scrolling
        $('#secondaryAjaxModal').off('shown.bs.modal.stack').on('shown.bs.modal.stack', function() {
            $('.modal-backdrop').last().css('z-index', 1058);
        });

        $('#secondaryAjaxModal').off('hidden.bs.modal.stack').on('hidden.bs.modal.stack', function() {
            if ($('#AjaxModal').is(':visible') || $('.modal.show').length) {
                $('body').addClass('modal-open');
            }
        });

        $(document).on('click', '.btn-teacher-delete', function(e) {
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
                    title: 'Delete teacher?',
                    text: 'This action cannot be undone.',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete',
                    confirmButtonColor: '#d33'
                }).then(function(result) {
                    if (result.isConfirmed) remove();
                });
            } else if (confirm('Delete this teacher?')) remove();
        });

        // =========================================================================
        // COLUMN-WISE LIVE SEARCH FILTERS (Positioned below table, above pagination)
        // =========================================================================
        function positionTeacherFilters() {
            const $box = $('#teacherFiltersBox');
            const $dtBottom = $('#teachersTable_wrapper .dt-bottom');
            if ($dtBottom.length && $box.length) {
                if (!$box.next().is($dtBottom)) {
                    $box.insertBefore($dtBottom);
                }
            }
        }

        function updateFilterBadge() {
            let activeCount = 0;
            $('.teacher-col-filter').each(function() {
                if (($(this).val() || '').trim() !== '') {
                    activeCount++;
                }
            });
            const $badge = $('#activeFilterBadge');
            const $count = $('#activeFilterCount');
            if (activeCount > 0) {
                $count.text(activeCount);
                $badge.removeClass('d-none');
            } else {
                $badge.addClass('d-none');
            }
        }

        // Position filters above pagination on DataTables init / draw / ready
        $(document).on('init.dt draw.dt', function() {
            positionTeacherFilters();
        });

        function initTeacherQuickFilters() {
            $('.teacher-select2-filter').each(function() {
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
            positionTeacherFilters();
            setTimeout(positionTeacherFilters, 150);
            initTeacherQuickFilters();
        });

        // Pass filter parameters on every DataTables AJAX call
        $('.AjaxDataTable').on('preXhr.dt', function(e, settings, data) {
            const $upzOpt = $('.teacher-col-filter[data-col="upazila"]').find('option:selected');
            const $distOpt = $('.teacher-col-filter[data-col="district"]').find('option:selected');
            const $divOpt = $('.teacher-col-filter[data-col="division"]').find('option:selected');

            data.filter_subject = ($('.teacher-col-filter[data-col="subject"]').val() || '').trim();
            data.filter_class = ($('.teacher-col-filter[data-col="class"]').val() || '').trim();
            data.filter_upazila_id = ($('.teacher-col-filter[data-col="upazila"]').val() || '').trim();
            data.filter_upazila = String($upzOpt.data('upazila-name') || '').trim();
            data.filter_district_id = ($('.teacher-col-filter[data-col="district"]').val() || '').trim();
            data.filter_district = String($distOpt.data('district-name') || '').trim();
            data.filter_division_id = ($('.teacher-col-filter[data-col="division"]').val() || '').trim();
            data.filter_division = String($divOpt.data('division-name') || '').trim();
        });

        // Live filter change event for Select2 quick filters
        let teacherFilterTimer;
        let isFilterSyncing = false;

        function filterUpazilaOptions(distId, divId) {
            const $upzSelect = $('.teacher-select2-filter[data-col="upazila"]');
            $upzSelect.find('option').each(function() {
                const val = $(this).val();
                if (!val) {
                    $(this).prop('disabled', false);
                    return;
                }
                const optDistId = String($(this).data('district-id') || '');
                const optDivId = String($(this).data('division-id') || '');
                const allow = distId ?
                    optDistId === String(distId) :
                    (divId ? optDivId === String(divId) : true);
                $(this).prop('disabled', !allow);
            });
        }

        // 1. Upazila-First Cascading: Selecting Upazila auto-populates District & Division
        $(document).on('change', '.teacher-select2-filter[data-col="upazila"]', function() {
            if (isFilterSyncing) return;
            const $upzOpt = $(this).find('option:selected');
            const upzVal = ($(this).val() || '').trim();
            const distId = String($upzOpt.data('district-id') || '');
            const divId = String($upzOpt.data('division-id') || '');
            const $distSelect = $('.teacher-select2-filter[data-col="district"]');
            const $divSelect = $('.teacher-select2-filter[data-col="division"]');

            if (upzVal && distId) {
                isFilterSyncing = true;
                $distSelect.find('option').prop('disabled', false);

                if (String($distSelect.val() || '') !== distId) {
                    $distSelect.val(distId).trigger('change.select2');
                }
                if (divId && String($divSelect.val() || '') !== divId) {
                    $divSelect.val(divId).trigger('change.select2');
                }
                filterUpazilaOptions(distId, divId);

                isFilterSyncing = false;
            }
        });

        // 2. Cascading District -> Upazila filter + Auto-sync Division
        $(document).on('change', '.teacher-select2-filter[data-col="district"]', function() {
            if (isFilterSyncing) return;
            const $distOpt = $(this).find('option:selected');
            const distId = ($(this).val() || '').trim();
            const divId = String($distOpt.data('division-id') || '');
            const $upzSelect = $('.teacher-select2-filter[data-col="upazila"]');
            const $divSelect = $('.teacher-select2-filter[data-col="division"]');

            isFilterSyncing = true;

            if (distId && divId && String($divSelect.val() || '') !== divId) {
                $divSelect.val(divId).trigger('change.select2');
            }

            const activeDivId = distId ? divId : String($divSelect.val() || '');
            filterUpazilaOptions(distId, activeDivId);

            const currentUpzDistId = String($upzSelect.find('option:selected').data('district-id') || '');
            if (distId && currentUpzDistId && currentUpzDistId !== distId) {
                $upzSelect.val('').trigger('change.select2');
            } else {
                $upzSelect.trigger('change.select2');
            }

            isFilterSyncing = false;
        });

        // 3. Cascading Division -> District & Upazila filter
        $(document).on('change', '.teacher-select2-filter[data-col="division"]', function() {
            if (isFilterSyncing) return;
            const divId = ($(this).val() || '').trim();
            const $distSelect = $('.teacher-select2-filter[data-col="district"]');
            const $upzSelect = $('.teacher-select2-filter[data-col="upazila"]');

            isFilterSyncing = true;

            // Filter Districts by Division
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
            filterUpazilaOptions(activeDistId, divId);

            if ($upzSelect.find('option:selected').prop('disabled')) {
                $upzSelect.val('').trigger('change.select2');
            } else {
                $upzSelect.trigger('change.select2');
            }

            isFilterSyncing = false;
        });

        $(document).on('change', '.teacher-select2-filter', function() {
            setTimeout(updateFilterBadge, 0);
            clearTimeout(teacherFilterTimer);
            teacherFilterTimer = setTimeout(function() {
                updateFilterBadge();
                $('.AjaxDataTable').DataTable().ajax.reload();
            }, 120);
        });

        // 4. Clear all column filters
        $(document).on('click', '#btnResetTableFilters', function(e) {
            e.preventDefault();
            isFilterSyncing = true;
            $('.teacher-select2-filter').each(function() {
                $(this).find('option').prop('disabled', false);
                $(this).val('').trigger('change.select2');
            });
            isFilterSyncing = false;
            updateFilterBadge();
            $('.AjaxDataTable').DataTable().ajax.reload();
        });
    </script>
@endsection
