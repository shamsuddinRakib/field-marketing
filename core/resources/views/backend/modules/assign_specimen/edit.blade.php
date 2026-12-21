@extends('backend.layouts.master')

@section('meta')
    <title>Edit Assignment #{{ $assignSpecimen->id }}</title>
@endsection

@php
    $visitType = $assignSpecimen->resolvedVisitType();
    $customerType = $assignSpecimen->teacher_id ? 'teacher' : ($assignSpecimen->library_id ? 'library' : '');
    $teacher = $assignSpecimen->teacher;
    $institution = $teacher?->institution;
    $upazila =
        $assignSpecimen->upazila ??
        ($teacher?->upazila ?? ($institution?->upazila ?? $assignSpecimen->library?->upazila));
    $district =
        $assignSpecimen->district ??
        ($teacher?->district ?? ($institution?->district ?? $assignSpecimen->library?->district));
    $division =
        $assignSpecimen->division ??
        ($teacher?->division ?? ($institution?->division ?? $assignSpecimen->library?->division));

    $teacherPhone = $teacher?->phone ?? '';
    $teacherName = $teacher?->teacher_name ?? '';
    $institutionName = $institution?->institution_name ?? '';
    $upazilaId = $upazila?->id ?? '';
    $upazilaName = $upazila?->upazila_name ?? '';
    $districtId = $district?->district_id ?? '';
    $districtName = $district?->district_name ?? '';
    $divisionId = $division?->id ?? '';
    $divisionName = $division?->name ?? ($division?->bn_name ?? '');
    $address =
        $assignSpecimen->address ?:
        ($teacher?->address ?:
        ($institution?->address ?:
        $assignSpecimen->library?->address ?? ''));
@endphp

@section('content')
    {{-- Breadcrumb & Title --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Specimen Assign</h6>
            <p class="fw-semibold mb-0">Edit Assignment #{{ $assignSpecimen->id }}</p>
        </div>

        <ul class="d-flex align-items-center gap-2 mb-0">
            <li class="fw-medium">
                <a href="{{ route('backend.dashboard') }}" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon> Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">
                <a href="{{ route('assign-specimen.index') }}" class="hover-text-primary">Specimen Assign</a>
            </li>
            <li>-</li>
            <li class="fw-medium">Edit #{{ $assignSpecimen->id }}</li>
        </ul>

        {{-- Button on a new line (right aligned) --}}
        <div class="text-end w-100">
            <a href="{{ route('assign-specimen.index') }}" class="btn btn-secondary bg-dark">
                <i data-feather="arrow-left" class="me-2"></i>Back to Specimen Assign
            </a>
        </div>
    </div>

    {{-- Form --}}
    <form id="assignSpecimenEditForm" action="{{ route('assign-specimen.update', $assignSpecimen->id) }}" method="POST"
        enctype="multipart/form-data">
        @csrf
        @method('PUT')

        {{-- 1. ASSIGNMENT INFORMATION --}}
        <div class="card mb-16">
            <div class="card-body">
                <h6 class="mb-12 fw-semibold">Assignment Information</h6>

                {{-- Hidden Location IDs --}}
                <input type="hidden" name="upazila_id" id="specimenHiddenUpazilaId" value="{{ $upazilaId }}">
                <input type="hidden" name="district_id" id="specimenHiddenDistrictId" value="{{ $districtId }}">
                <input type="hidden" name="division_id" id="specimenHiddenDivisionId" value="{{ $divisionId }}">

                <div class="row g-3">
                    <div class="col-md-4 mb-12">
                        <label class="form-label text-sm mb-8">Marketing Representative <span
                                class="text-danger">*</span></label>
                        <select class="form-control form-control-sm js-s2-ajax" name="user_id" id="specimenRepSelect"
                            data-url="{{ route('marketing-representative.marketing-representatives.select2') }}"
                            data-placeholder="Select Marketing Representative" required>
                            @if ($assignSpecimen->user)
                                <option value="{{ $assignSpecimen->user->id }}" selected>{{ $assignSpecimen->user->name }}
                                </option>
                            @endif
                        </select>
                    </div>

                    <div class="col-md-4 mb-12">
                        <label class="form-label text-sm mb-8">Visit Type <span class="text-danger">*</span></label>
                        <select class="form-control form-control-sm" name="visit_type" id="specimenVisitType" required>
                            <option value="specimen" {{ $visitType === 'specimen' ? 'selected' : '' }}>With Specimen
                                Product</option>
                            <option value="visit_only" {{ $visitType === 'visit_only' ? 'selected' : '' }}>Visit Only (No
                                Product)</option>
                        </select>
                    </div>

                    <div class="col-md-4 mb-12">
                        <label class="form-label text-sm mb-8">Recipient Type <span class="text-danger">*</span></label>
                        <select class="form-control form-control-sm" name="customer_type" id="specimenCustomerType"
                            required>
                            <option value="">Select Type</option>
                            <option value="teacher" {{ $customerType === 'teacher' ? 'selected' : '' }}>Teacher</option>
                            <option value="library" {{ $customerType === 'library' ? 'selected' : '' }}>Library</option>
                        </select>
                    </div>

                    {{-- LIBRARY ONLY --}}
                    <div class="col-md-12 mb-12" id="specimenLibraryWrap"
                        style="display:{{ $customerType === 'library' ? 'block' : 'none' }}">
                        <div class="d-flex align-items-center justify-content-between mb-8">
                            <label class="form-label text-sm mb-0">Select Library <span class="text-danger">*</span></label>
                            @if (Route::has('library.libraries.createModal') &&
                                    (auth()->user()?->canDo('library.libraries.store') || auth()->user()?->isSuper()))
                                <button type="button"
                                    class="btn btn-xs btn-outline-primary radius-6 d-inline-flex align-items-center gap-1 AjaxModal"
                                    style="padding: 2px 8px; font-size: 11px;"
                                    data-ajax-modal="{{ route('library.libraries.createModal') }}" data-size="lg"
                                    data-onload="AssignSpecimenQuickAdd.onLoadLibrary"
                                    data-onsuccess="AssignSpecimenQuickAdd.onLibraryCreated">
                                    <iconify-icon icon="ic:baseline-plus"></iconify-icon> Add Library
                                </button>
                            @endif
                        </div>
                        <select class="form-control form-control-sm" name="library_id" id="specimenLibrarySelect"
                            data-placeholder="Select Library">
                            @if ($assignSpecimen->library)
                                <option value="{{ $assignSpecimen->library->id }}" selected>
                                    {{ $assignSpecimen->library->library_name }}</option>
                            @endif
                        </select>
                    </div>

                    {{-- TEACHER CASCADE FIELDS WRAP --}}
                    <div class="col-12" id="specimenTeacherFieldsWrap"
                        style="display:{{ $customerType === 'teacher' ? 'block' : 'none' }}">
                        <div class="row g-3">
                            {{-- Row 1: Location Drilldown --}}
                            <div class="col-md-4 mb-12">
                                <label class="form-label text-sm mb-8">Upazila</label>
                                <select class="form-control form-control-sm" id="specimenUpazilaSelect"
                                    data-placeholder="Search / Select Upazila">
                                    @if ($upazilaId)
                                        <option value="{{ $upazilaId }}" selected>{{ $upazilaName }}</option>
                                    @endif
                                </select>
                            </div>

                            <div class="col-md-4 mb-12">
                                <label class="form-label text-sm mb-8">District</label>
                                <input type="text" id="specimenDistrictDisplay"
                                    class="form-control form-control-sm radius-8 bg-light" value="{{ $districtName }}"
                                    placeholder="District" readonly>
                            </div>

                            <div class="col-md-4 mb-12">
                                <label class="form-label text-sm mb-8">Division</label>
                                <input type="text" id="specimenDivisionDisplay"
                                    class="form-control form-control-sm radius-8 bg-light" value="{{ $divisionName }}"
                                    placeholder="Division" readonly>
                            </div>

                            {{-- Row 2: Institution & Teacher/Phone --}}
                            <div class="col-md-6 mb-12">
                                <div class="d-flex align-items-center justify-content-between mb-8">
                                    <label class="form-label text-sm mb-0">Institution</label>
                                    @if (Route::has('institution.institutions.createModal') &&
                                            (auth()->user()?->canDo('institution.institutions.store') || auth()->user()?->isSuper()))
                                        <button type="button"
                                            class="btn btn-xs btn-outline-primary radius-6 d-inline-flex align-items-center gap-1 AjaxModal"
                                            style="padding: 2px 8px; font-size: 11px;"
                                            data-ajax-modal="{{ route('institution.institutions.createModal') }}"
                                            data-size="lg" data-onload="AssignSpecimenQuickAdd.onLoadInstitution"
                                            data-onsuccess="AssignSpecimenQuickAdd.onInstitutionCreated">
                                            <iconify-icon icon="ic:baseline-plus"></iconify-icon> Add Institution
                                        </button>
                                    @endif
                                </div>
                                <select class="form-control form-control-sm" id="specimenInstitutionSelect"
                                    data-placeholder="Select Institution">
                                    @if ($institution)
                                        <option value="{{ $institution->id }}" selected>
                                            {{ $institution->institution_name }}</option>
                                    @endif
                                </select>
                            </div>

                            <div class="col-md-6 mb-12">
                                <div class="d-flex align-items-center justify-content-between mb-8">
                                    <label class="form-label text-sm mb-0">Search / Select Teacher <span
                                            class="text-danger">*</span></label>
                                    @if (Route::has('teacher.teachers.createModal') &&
                                            (auth()->user()?->canDo('teacher.teachers.store') || auth()->user()?->isSuper()))
                                        <button type="button"
                                            class="btn btn-xs btn-outline-primary radius-6 d-inline-flex align-items-center gap-1 AjaxModal"
                                            style="padding: 2px 8px; font-size: 11px;"
                                            data-ajax-modal="{{ route('teacher.teachers.createModal') }}" data-size="xl"
                                            data-onload="AssignSpecimenQuickAdd.onLoadTeacher"
                                            data-onsuccess="AssignSpecimenQuickAdd.onTeacherCreated">
                                            <iconify-icon icon="ic:baseline-plus"></iconify-icon> Add Teacher
                                        </button>
                                    @endif
                                </div>
                                <select class="form-control form-control-sm" name="teacher_id"
                                    id="specimenTeacherPhoneSelect" data-placeholder="Search by Phone or Name">
                                    @if ($teacher)
                                        <option value="{{ $teacher->id }}" selected>
                                            {{ $teacherPhone ?: '—' }}{{ $teacherName ? " ({$teacherName})" : '' }}{{ $institutionName ? " - {$institutionName}" : '' }}
                                        </option>
                                    @endif
                                </select>
                            </div>

                            {{-- Row 3: Teacher Name, Institution Name, Inst Type --}}
                            <div class="col-md-4 mb-12">
                                <label class="form-label text-sm mb-8">Teacher Name</label>
                                <input type="text" id="specimenTeacherName"
                                    class="form-control form-control-sm radius-8 bg-light" value="{{ $teacherName }}"
                                    placeholder="Teacher Name" readonly>
                            </div>

                            <div class="col-md-4 mb-12">
                                <label class="form-label text-sm mb-8">Institution Name</label>
                                <input type="text" id="specimenInstitutionName"
                                    class="form-control form-control-sm radius-8 bg-light" value="{{ $institutionName }}"
                                    placeholder="Institution Name" readonly>
                            </div>

                            <div class="col-md-4 mb-12">
                                <label class="form-label text-sm mb-8">Type <span class="text-danger">*</span></label>
                                <select class="form-control form-control-sm" name="assign_inst_type"
                                    id="specimenAssignInstType">
                                    <option value="">Select Type</option>
                                    <option value="school"
                                        {{ $assignSpecimen->assign_inst_type === 'school' ? 'selected' : '' }}>School
                                    </option>
                                    <option value="college"
                                        {{ $assignSpecimen->assign_inst_type === 'college' ? 'selected' : '' }}>College
                                    </option>
                                    <option value="coaching"
                                        {{ $assignSpecimen->assign_inst_type === 'coaching' ? 'selected' : '' }}>Coaching
                                    </option>
                                    <option value="batch"
                                        {{ $assignSpecimen->assign_inst_type === 'batch' ? 'selected' : '' }}>Batch
                                    </option>
                                </select>
                            </div>

                            {{-- Row 4: Address --}}
                            <div class="col-12 mb-12">
                                <label class="form-label text-sm mb-8">Address</label>
                                <input type="text" name="address" id="specimenAddress"
                                    class="form-control form-control-sm radius-8" value="{{ $address }}"
                                    placeholder="Teacher / Institution Address">
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label text-sm mb-8">Note</label>
                        <input type="text" name="note" class="form-control form-control-sm radius-8"
                            value="{{ $assignSpecimen->note }}" placeholder="Optional note">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-sm mb-8">Attachment <span class="text-danger d-none"
                                id="specimenAttachmentReqStar">*</span></label>
                        <input type="file" name="attachment" id="specimenAttachmentInput"
                            data-has-existing="{{ !empty($assignSpecimen->attachment) ? '1' : '0' }}"
                            class="form-control form-control-sm radius-8 p-1"
                            accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt">
                        <small class="text-danger d-none mt-1" id="specimenAttachmentReqHint">Attachment is required for
                            Library.</small>
                        @if (!empty($assignSpecimen->attachment))
                            <small class="d-block mt-1 text-muted">
                                Current file: <a href="{{ asset($assignSpecimen->attachment) }}" target="_blank"
                                    class="text-primary">Open</a>
                            </small>
                        @endif
                    </div>


                    <div class="col-12" id="specimenVisitOnlyNotice"
                        style="{{ $visitType === 'visit_only' ? '' : 'display:none;' }}">
                        <div class="alert alert-info py-10 px-14 mb-0 text-sm d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:info-circle-outline" class="text-lg flex-shrink-0"></iconify-icon>
                            <span><strong>Visit Only Mode:</strong> No specimen books/products will be deducted from MR
                                stock. This visit will still be recorded and counted in Quarterly Unique Visits.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. REUSABLE POS PRODUCT PICKER COMPONENT (Pre-populated with existing items) --}}
        <div id="specimenProductPickerWrap" style="{{ $visitType === 'visit_only' ? 'display:none;' : '' }}">
            @include('backend.modules.products.partial.product_item_picker', [
                'items' => $assignSpecimen->items,
                'copy_type' => 'specimen',
                'user_selector' => '#specimenRepSelect',
            ])
        </div>

        {{-- 3. ACTIONS --}}
        <div class="d-flex justify-content-end gap-2 mt-24 mb-32">
            <a href="{{ route('assign-specimen.index') }}" class="btn btn-sm btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-sm btn-primary" id="btnSubmitSpecimen">Update Assignment</button>
        </div>
    </form>
@endsection

@section('script')
    @include('backend.modules.assign_specimen.partial.quick_add_scripts')
    
    <script>
        (function() {
            function toggleVisitType() {
                const isVisitOnly = $('#specimenVisitType').val() === 'visit_only';
                $('#specimenProductPickerWrap').toggle(!isVisitOnly);
                $('#specimenProductPickerWrap .pos-cart-row :input').prop('disabled', isVisitOnly);
                $('#specimenVisitOnlyNotice').toggle(isVisitOnly);
                $('#assignSpecimenEditForm').attr('data-allow-empty-items', isVisitOnly ? 'true' : 'false');
            }

            $('#specimenVisitType').on('change', toggleVisitType);
            toggleVisitType();

            function toggleRecipient() {
                const type = $('#specimenCustomerType').val();
                const isTeacher = type === 'teacher';
                const isLibrary = type === 'library';

                $('#specimenTeacherFieldsWrap').toggle(isTeacher);
                $('#specimenLibraryWrap').toggle(isLibrary);

                if (!isTeacher) {
                    $('#specimenUpazilaSelect').val(null).trigger('change');
                    $('#specimenDistrictDisplay').val('');
                    $('#specimenDivisionDisplay').val('');
                    $('#specimenInstitutionSelect').val(null).trigger('change');
                    $('#specimenTeacherPhoneSelect').val(null).trigger('change');
                    $('#specimenTeacherName').val('');
                    $('#specimenInstitutionName').val('');
                    $('#specimenAssignInstType').val('');
                    $('#specimenAddress').val('');
                    $('#specimenHiddenUpazilaId').val('');
                    $('#specimenHiddenDistrictId').val('');
                    $('#specimenHiddenDivisionId').val('');
                }
                if (!isLibrary) {
                    $('#specimenLibrarySelect').val(null).trigger('change');
                }
            }

            $('#specimenCustomerType').on('change', toggleRecipient);

            function autoDetectInstType(name) {
                if (!name) return;
                const lower = name.toLowerCase();
                const $type = $('#specimenAssignInstType');
                if ($type.val()) return;

                if (lower.includes('college') || lower.includes('কলেজ')) {
                    $type.val('college');
                } else if (lower.includes('school') || lower.includes('স্কুল') || lower.includes('বিদ্যালয়') || lower
                    .includes('মাদ্রাসা') || lower.includes('madrasah')) {
                    $type.val('school');
                } else if (lower.includes('coaching') || lower.includes('কোচিং')) {
                    $type.val('coaching');
                } else if (lower.includes('batch') || lower.includes('ব্যাচ')) {
                    $type.val('batch');
                }
            }

            // Upazila Select2
            $('#specimenUpazilaSelect').select2({
                width: '100%',
                placeholder: 'Search / Select Upazila',
                allowClear: true,
                ajax: {
                    url: "{{ route('assign-specimen.upazilas.select2') }}",
                    dataType: 'json',
                    delay: 200,
                    cache: false,
                    data: function(params) {
                        return {
                            q: params.term || '',
                            user_id: $('#specimenRepSelect').val() || ''
                        };
                    },
                    processResults: data => data
                }
            }).on('select2:select', function(e) {
                const data = e.params.data || {};
                $('#specimenHiddenUpazilaId').val(data.id || '');
                $('#specimenHiddenDistrictId').val(data.district_id || '');
                $('#specimenHiddenDivisionId').val(data.division_id || '');
                $('#specimenDistrictDisplay').val(data.district_name || '');
                $('#specimenDivisionDisplay').val(data.division_name || '');

                $('#specimenInstitutionSelect').empty().val(null).trigger('change');
                $('#specimenTeacherPhoneSelect').empty().val(null).trigger('change');
                $('#specimenTeacherName').val('');
                $('#specimenInstitutionName').val('');
            }).on('select2:clear', function() {
                $('#specimenHiddenUpazilaId').val('');
                $('#specimenHiddenDistrictId').val('');
                $('#specimenHiddenDivisionId').val('');
                $('#specimenDistrictDisplay').val('');
                $('#specimenDivisionDisplay').val('');
                $('#specimenInstitutionSelect').empty().val(null).trigger('change');
                $('#specimenTeacherPhoneSelect').empty().val(null).trigger('change');
                $('#specimenTeacherName').val('');
                $('#specimenInstitutionName').val('');
            });

            $('#specimenRepSelect').on('change.repCascade', function() {
                $('#specimenUpazilaSelect').empty().val(null).trigger('change');
                $('#specimenHiddenUpazilaId').val('');
                $('#specimenHiddenDistrictId').val('');
                $('#specimenHiddenDivisionId').val('');
                $('#specimenDistrictDisplay').val('');
                $('#specimenDivisionDisplay').val('');
                $('#specimenInstitutionSelect').empty().val(null).trigger('change');
                $('#specimenTeacherPhoneSelect').empty().val(null).trigger('change');
                $('#specimenTeacherName').val('');
                $('#specimenInstitutionName').val('');
                $('#specimenAddress').val('');
                $('#specimenLibrarySelect').empty().val(null).trigger('change');
            });

            // Institution Select2
            $('#specimenInstitutionSelect').select2({
                width: '100%',
                placeholder: 'Select Institution',
                allowClear: true,
                ajax: {
                    url: "{{ route('assign-specimen.institutions.select2') }}",
                    dataType: 'json',
                    delay: 200,
                    cache: false,
                    data: function(params) {
                        return {
                            q: params.term || '',
                            upazila_id: $('#specimenHiddenUpazilaId').val() || $('#specimenUpazilaSelect')
                                .val() || ''
                        };
                    },
                    processResults: data => data
                }
            }).on('select2:select', function(e) {
                const data = e.params.data || {};
                $('#specimenInstitutionName').val(data.text || '');

                if (!$('#specimenUpazilaSelect').val() && data.upazila_id) {
                    const opt = new Option(data.upazila_name, data.upazila_id, true, true);
                    $('#specimenUpazilaSelect').append(opt).trigger('change.select2');
                    $('#specimenHiddenUpazilaId').val(data.upazila_id || '');
                    $('#specimenHiddenDistrictId').val(data.district_id || '');
                    $('#specimenHiddenDivisionId').val(data.division_id || '');
                    $('#specimenDistrictDisplay').val(data.district_name || '');
                    $('#specimenDivisionDisplay').val(data.division_name || '');
                }

                if (data.address && !$('#specimenAddress').val()) {
                    $('#specimenAddress').val(data.address);
                }

                autoDetectInstType(data.text || '');

                $('#specimenTeacherPhoneSelect').empty().val(null).trigger('change');
                $('#specimenTeacherName').val('');
            }).on('select2:clear', function() {
                $('#specimenInstitutionName').val('');
                $('#specimenTeacherPhoneSelect').empty().val(null).trigger('change');
                $('#specimenTeacherName').val('');
            });

            // Teacher / Phone Select2
            $('#specimenTeacherPhoneSelect').select2({
                width: '100%',
                placeholder: 'Search by Phone or Name',
                allowClear: true,
                ajax: {
                    url: "{{ route('assign-specimen.teachersByPhone.select2') }}",
                    dataType: 'json',
                    delay: 200,
                    cache: false,
                    data: function(params) {
                        return {
                            q: params.term || '',
                            upazila_id: $('#specimenHiddenUpazilaId').val() || $('#specimenUpazilaSelect')
                                .val() || '',
                            institution_id: $('#specimenInstitutionSelect').val() || ''
                        };
                    },
                    processResults: data => data
                }
            }).on('select2:select', function(e) {
                const data = e.params.data || {};
                $('#specimenTeacherName').val(data.teacher_name || '');
                if (data.institution_name) {
                    $('#specimenInstitutionName').val(data.institution_name);
                }

                if (data.address) {
                    $('#specimenAddress').val(data.address);
                }

                if (!$('#specimenUpazilaSelect').val() && data.upazila_id) {
                    const opt = new Option(data.upazila_name, data.upazila_id, true, true);
                    $('#specimenUpazilaSelect').append(opt).trigger('change.select2');
                    $('#specimenHiddenUpazilaId').val(data.upazila_id || '');
                    $('#specimenHiddenDistrictId').val(data.district_id || '');
                    $('#specimenHiddenDivisionId').val(data.division_id || '');
                    $('#specimenDistrictDisplay').val(data.district_name || '');
                    $('#specimenDivisionDisplay').val(data.division_name || '');
                }

                if (!$('#specimenInstitutionSelect').val() && data.institution_id) {
                    const opt = new Option(data.institution_name, data.institution_id, true, true);
                    $('#specimenInstitutionSelect').append(opt).trigger('change.select2');
                }

                autoDetectInstType(data.institution_name || '');
            }).on('select2:clear', function() {
                $('#specimenTeacherName').val('');
                if (!$('#specimenInstitutionSelect').val()) {
                    $('#specimenInstitutionName').val('');
                }
            });

            // Library Select2 (scoped strictly to selected MR's assigned upazilas)
            $('#specimenLibrarySelect').select2({
                width: '100%',
                placeholder: 'Select Library',
                allowClear: true,
                ajax: {
                    url: "{{ route('assign-specimen.libraries.select2') }}",
                    dataType: 'json',
                    delay: 200,
                    cache: false,
                    data: function(params) {
                        return {
                            q: params.term || '',
                            user_id: $('#specimenRepSelect').val() || ''
                        };
                    },
                    processResults: data => data
                }
            }).on('select2:select', function(e) {
                const data = e.params.data || {};
                if (data.upazila_id) $('#specimenHiddenUpazilaId').val(data.upazila_id);
                if (data.district_id) $('#specimenHiddenDistrictId').val(data.district_id);
                if (data.division_id) $('#specimenHiddenDivisionId').val(data.division_id);
                if (data.address) $('#specimenAddress').val(data.address);
            }).on('select2:clear', function() {
                $('#specimenHiddenUpazilaId').val('');
                $('#specimenHiddenDistrictId').val('');
                $('#specimenHiddenDivisionId').val('');
            });

            if (window.S2 && typeof window.S2.auto === 'function') {
                window.S2.auto();
            }
        })();
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sel = document.getElementById('specimenCustomerType');
            const star = document.getElementById('specimenAttachmentReqStar');
            const hint = document.getElementById('specimenAttachmentReqHint');
            const inp = document.getElementById('specimenAttachmentInput');

            function sync() {
                const isLib = sel && sel.value === 'library';
                const hasExisting = inp && inp.getAttribute('data-has-existing') === '1';
                if (star) star.classList.toggle('d-none', !isLib);
                if (hint) {
                    hint.classList.toggle('d-none', !(isLib && !hasExisting));
                    hint.classList.toggle('d-block', isLib && !hasExisting);
                }
                if (inp) inp.required = isLib && !hasExisting;
            }
            if (sel) sel.addEventListener('change', sync);
            sync();
        });
    </script>
@endsection
