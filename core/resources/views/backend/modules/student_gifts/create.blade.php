@extends('backend.layouts.master')

@section('meta')
    <title>Add Student Gift</title>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Student Gifts</h6>
            <p class="fw-semibold mb-0">Gift Books to Weak Student (From Specimen Stock)</p>
        </div>

        <ul class="d-flex align-items-center gap-2 mb-0">
            <li class="fw-medium">
                <a href="{{ route('backend.dashboard') }}" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon> Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">
                <a href="{{ route('student-gifts.index') }}" class="hover-text-primary">Student Gifts</a>
            </li>
            <li>-</li>
            <li class="fw-medium">Add Student Gift</li>
        </ul>

        <div class="text-end w-100">
            <a href="{{ route('student-gifts.index') }}" class="btn btn-secondary bg-dark">
                <i data-feather="arrow-left" class="me-2"></i>Back to Student Gifts
            </a>
        </div>
    </div>

    <form id="studentGiftCreateForm" action="{{ route('student-gifts.store') }}" method="POST">
        @csrf

        {{-- 1. STUDENT & MR INFORMATION --}}
        <div class="card mb-16">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-12">
                    <h6 class="mb-0 fw-semibold">Student Gift Information</h6>
                    <span class="bg-info-focus text-info-600 border border-info-main px-12 py-4 radius-4 fw-medium text-xs">Deducts from Specimen Stock (৳0.00)</span>
                </div>

                <div class="row g-3">
                    {{-- Marketing Representative --}}
                    <div class="col-md-6 mb-12">
                        <label class="form-label text-sm mb-8">Marketing Representative <span class="text-danger">*</span></label>
                        @php
                            $userRep = auth()->user()->representative ?? \App\Models\backend\MarketingRepresentative::where('user_id', auth()->id())->first();
                        @endphp
                        <select class="form-control form-control-sm js-s2-ajax" name="user_id" id="studentGiftUserSelect"
                            data-url="{{ route('marketing-representative.marketing-representatives.select2') }}"
                            data-placeholder="Select Marketing Representative" required>
                            @if ($userRep)
                                <option value="{{ auth()->id() }}" selected>{{ auth()->user()->name }} ({{ $userRep->employee_id }})</option>
                            @else
                                <option value="">Select Representative</option>
                            @endif
                        </select>
                        <div class="invalid-feedback d-block user_id-error" style="display:none"></div>
                    </div>

                    {{-- Student Name --}}
                    <div class="col-md-6 mb-12">
                        <label class="form-label text-sm mb-8">Student Name <span class="text-danger">*</span></label>
                        <input type="text" name="student_name" id="giftStudentName" class="form-control form-control-sm radius-8"
                            placeholder="Enter student name" required>
                        <div class="invalid-feedback d-block student_name-error" style="display:none"></div>
                    </div>

                    {{-- Student Phone --}}
                    <div class="col-md-4 mb-12">
                        <label class="form-label text-sm mb-8">Phone Number</label>
                        <input type="text" name="student_phone" class="form-control form-control-sm radius-8"
                            placeholder="Enter phone number">
                        <div class="invalid-feedback d-block student_phone-error" style="display:none"></div>
                    </div>

                    {{-- Course Class --}}
                    <div class="col-md-4 mb-12">
                        <label class="form-label text-sm mb-8">Course Class <span class="text-danger">*</span></label>
                        <select name="course_class_id" id="giftCourseClass" class="form-select form-select-sm radius-8" required>
                            <option value="">Select Class</option>
                            @foreach ($classes as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block course_class_id-error" style="display:none"></div>
                    </div>

                    {{-- Institution --}}
                    <div class="col-md-4 mb-12">
                        <label class="form-label text-sm mb-8">Institution</label>
                        <select name="institution_id" id="giftStudentInst"
                            class="form-control form-control-sm js-s2-ajax"
                            data-url="{{ route('spot-sales.institutions.select2') }}"
                            data-tags="true"
                            data-placeholder="Search institution or type name">
                            <option value="">Select or type institution</option>
                        </select>
                        <div class="invalid-feedback d-block institution_id-error" style="display:none"></div>
                    </div>

                    {{-- Address --}}
                    <div class="col-md-6 mb-12">
                        <label class="form-label text-sm mb-8">Address</label>
                        <input type="text" name="address" class="form-control form-control-sm radius-8"
                            placeholder="Student address (optional)">
                        <div class="invalid-feedback d-block address-error" style="display:none"></div>
                    </div>

                    {{-- Note --}}
                    <div class="col-md-6 mb-12">
                        <label class="form-label text-sm mb-8">Note</label>
                        <input type="text" name="note" class="form-control form-control-sm radius-8"
                            placeholder="Write any note about this student gift...">
                        <div class="invalid-feedback d-block note-error" style="display:none"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. SPECIMEN PRODUCT PICKER --}}
        @include('backend.modules.products.partial.product_item_picker', [
            'show_price'    => false,
            'copy_type'     => 'specimen',
            'user_selector' => '#studentGiftUserSelect',
            'show_stock'    => true,
        ])

        {{-- 3. SUBMIT ACTIONS --}}
        <div class="d-flex justify-content-end gap-2 mt-16">
            <a href="{{ route('student-gifts.index') }}" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" id="btnSaveStudentGift" class="btn btn-primary">
                Confirm Student Gift
            </button>
        </div>
    </form>
@endsection

@section('script')
    <script>
        $(function() {
            if (window.S2 && typeof window.S2.auto === 'function') {
                window.S2.auto($('#studentGiftCreateForm'));
            }

            if ($.fn.select2) {
                $('#giftStudentInst').select2({
                    width: '100%',
                    tags: true,
                    placeholder: 'Search institution or type name',
                    allowClear: true,
                    ajax: {
                        url: "{{ route('spot-sales.institutions.select2') }}",
                        dataType: 'json',
                        delay: 250,
                        data: function(params) {
                            return {
                                q: params.term || '',
                                user_id: $('#studentGiftUserSelect').val() || ''
                            };
                        },
                        processResults: function(data) {
                            return { results: data.results || [] };
                        }
                    }
                });
            }

            $('#studentGiftUserSelect').on('change', function() {
                $('#giftStudentInst').val(null).trigger('change');
            });

            $('#studentGiftCreateForm').on('submit', function(e) {
                e.preventDefault();
                const $form = $(this);
                const $btn = $('#btnSaveStudentGift');

                $form.find('.invalid-feedback').hide().text('');
                $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');

                $.ajax({
                    url: $form.attr('action'),
                    type: 'POST',
                    data: $form.serialize(),
                    dataType: 'json',
                    success: function(res) {
                        if (res?.ok) {
                            if (window.Swal) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Success',
                                    text: res.msg || 'Student gift saved successfully',
                                    timer: 1400,
                                    showConfirmButton: false
                                }).then(() => {
                                    window.location.href = res.redirect || "{{ route('student-gifts.index') }}";
                                });
                            } else {
                                window.location.href = res.redirect || "{{ route('student-gifts.index') }}";
                            }
                        } else {
                            $btn.prop('disabled', false).text('Confirm Student Gift');
                            if (window.Swal) Swal.fire({ icon: 'error', title: 'Error', text: res?.msg || 'Failed' });
                        }
                    },
                    error: function(xhr) {
                        $btn.prop('disabled', false).text('Confirm Student Gift');
                        let msg = xhr.responseJSON?.msg || xhr.responseJSON?.message || 'Validation failed';
                        if (xhr.status === 422 && xhr.responseJSON?.errors) {
                            const errors = xhr.responseJSON.errors;
                            Object.keys(errors).forEach(key => {
                                const $err = $form.find('.' + key.replace(/\./g, '_') + '-error');
                                if ($err.length) $err.text(errors[key][0]).show();
                            });
                        }
                        if (window.Swal) Swal.fire({ icon: 'error', title: 'Error', text: msg });
                    }
                });
            });
        });
    </script>
@endsection
