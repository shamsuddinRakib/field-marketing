<script>
    (function() {
        const LIBRARY_UPAZILA_URL = "{{ Route::has('assign-specimen.upazilas.select2') ? route('assign-specimen.upazilas.select2') : (Route::has('library.libraries.upazilas.select2') ? route('library.libraries.upazilas.select2') : url('library/libraries/upazilas-select2')) }}";
        const INSTITUTION_UPAZILA_URL = "{{ Route::has('institution.institutions.upazilas.select2') ? route('institution.institutions.upazilas.select2') : (Route::has('marketing-representative.marketing-representatives.upazilas.select2') ? route('marketing-representative.marketing-representatives.upazilas.select2') : url('marketing-representative/marketing-representatives/upazilas-select2')) }}";
        const TEACHER_INSTITUTION_URL = "{{ Route::has('teacher.teachers.institutions.select2') ? route('teacher.teachers.institutions.select2') : (Route::has('institution.institutions.select2') ? route('institution.institutions.select2') : url('institution/institutions/select2')) }}";
        const DEPARTMENT_SELECT2_URL = "{{ Route::has('department.select2') ? route('department.select2') : url('department/department/select2') }}";
        const INSTITUTION_CREATE_MODAL_URL = "{{ Route::has('institution.institutions.createModal') ? route('institution.institutions.createModal') : '' }}";

        function detectInstType(name) {
            if (!name) return;
            const lower = String(name).toLowerCase();
            const $type = $('#specimenAssignInstType');
            if (!$type.length || $type.val()) return;

            if (lower.includes('college') || lower.includes('কলেজ')) {
                $type.val('college');
            } else if (lower.includes('school') || lower.includes('স্কুল') || lower.includes('বিদ্যালয়') || lower.includes('মাদ্রাসা') || lower.includes('madrasah')) {
                $type.val('school');
            } else if (lower.includes('coaching') || lower.includes('কোচিং')) {
                $type.val('coaching');
            } else if (lower.includes('batch') || lower.includes('ব্যাচ')) {
                $type.val('batch');
            }
        }

        function applySpecimenLocation(data) {
            if (!data) return;
            if (data.upazila_id) {
                const upzText = data.upazila_name || ('Upazila #' + data.upazila_id);
                const $upz = $('#specimenUpazilaSelect');
                if ($upz.length && String($upz.val() || '') !== String(data.upazila_id)) {
                    $upz.find('option[value="' + data.upazila_id + '"]').remove();
                    $upz.append(new Option(upzText, data.upazila_id, true, true)).trigger('change.select2');
                }
                $('#specimenHiddenUpazilaId').val(data.upazila_id || '');
            }
            if (data.district_id !== undefined && data.district_id !== null) {
                $('#specimenHiddenDistrictId').val(data.district_id || '');
                $('#specimenDistrictDisplay').val(data.district_name || '');
            }
            if (data.division_id !== undefined && data.division_id !== null) {
                $('#specimenHiddenDivisionId').val(data.division_id || '');
                $('#specimenDivisionDisplay').val(data.division_name || '');
            }
        }

        function initModalUpazilaSelect($modal, ajaxUrl, passRepUser) {
            $modal.find('.js-upazila-select').each(function() {
                const $select = $(this);
                const $form = $select.closest('form');
                if ($select.hasClass('select2-hidden-accessible')) return;

                $select.select2({
                    dropdownParent: $modal,
                    width: '100%',
                    placeholder: 'Select Upazila',
                    allowClear: true,
                    ajax: {
                        url: ajaxUrl,
                        dataType: 'json',
                        delay: 200,
                        data: params => {
                            const payload = { q: params.term || '' };
                            if (passRepUser) {
                                payload.user_id = $('#specimenRepSelect').val() || '';
                            }
                            return payload;
                        },
                        processResults: data => data
                    }
                }).on('select2:select', function(e) {
                    const item = e.params.data || {};
                    $form.find('[name="district_id"]').val(item.district_id || '');
                    $form.find('[name="district_name"]').val(item.district_name || '');
                    $form.find('[name="division_id"]').val(item.division_id || '');
                    $form.find('[name="division_name"]').val(item.division_name || '');
                }).on('select2:clear select2:unselect', function() {
                    $form.find('[name="district_id"], [name="district_name"], [name="division_id"], [name="division_name"]').val('');
                });
            });
        }

        window.AssignSpecimenQuickAdd = {
            onLoadLibrary: function($modal) {
                initModalUpazilaSelect($modal, LIBRARY_UPAZILA_URL, true);
            },

            onLibraryCreated: function(res) {
                if (!res || !res.ok || !res.id) return;
                const label = (res.library_name || 'Library') + (res.code ? ' (' + res.code + ')' : '');
                const $lib = $('#specimenLibrarySelect');
                $lib.find('option[value="' + res.id + '"]').remove();
                $lib.append(new Option(label, res.id, true, true)).trigger('change.select2');

                $('#specimenHiddenUpazilaId').val(res.upazila_id || '');
                $('#specimenHiddenDistrictId').val(res.district_id || '');
                $('#specimenHiddenDivisionId').val(res.division_id || '');
                if (res.address) {
                    $('#specimenAddress').val(res.address);
                }
            },

            onLoadInstitution: function($modal) {
                initModalUpazilaSelect($modal, INSTITUTION_UPAZILA_URL);

                // Convenience: pre-fill currently chosen upazila from assign_specimen form if available
                const upzId = $('#specimenUpazilaSelect').val() || $('#specimenHiddenUpazilaId').val();
                const upzName = $('#specimenUpazilaSelect option:selected').text();
                if (upzId && upzName) {
                    const $upzSelect = $modal.find('.js-upazila-select').first();
                    const $form = $upzSelect.closest('form');
                    $upzSelect.append(new Option(upzName, upzId, true, true)).trigger('change.select2');
                    $form.find('[name="district_id"]').val($('#specimenHiddenDistrictId').val() || '');
                    $form.find('[name="district_name"]').val($('#specimenDistrictDisplay').val() || '');
                    $form.find('[name="division_id"]').val($('#specimenHiddenDivisionId').val() || '');
                    $form.find('[name="division_name"]').val($('#specimenDivisionDisplay').val() || '');
                }
            },

            onInstitutionCreated: function(res) {
                if (!res || !res.ok || !res.id) return;

                applySpecimenLocation(res);

                const instLabel = (res.institution_name || 'Institution') + (res.code ? ' (' + res.code + ')' : '');
                const $inst = $('#specimenInstitutionSelect');
                $inst.find('option[value="' + res.id + '"]').remove();
                $inst.append(new Option(instLabel, res.id, true, true)).trigger('change.select2');
                $('#specimenInstitutionName').val(instLabel);

                if (res.address && !$('#specimenAddress').val()) {
                    $('#specimenAddress').val(res.address);
                }

                detectInstType(instLabel);

                $('#specimenTeacherPhoneSelect').empty().val(null).trigger('change');
                $('#specimenTeacherName').val('');
            },

            onLoadTeacher: function($modal) {
                const $instSelect = $modal.find('.js-institution-select');
                $instSelect.each(function() {
                    const $select = $(this);
                    if ($select.hasClass('select2-hidden-accessible')) return;
                    $select.select2({
                        dropdownParent: $modal,
                        width: '100%',
                        placeholder: 'Select Institution',
                        allowClear: true,
                        ajax: {
                            url: TEACHER_INSTITUTION_URL,
                            dataType: 'json',
                            delay: 200,
                            data: params => ({ q: params.term || '' }),
                            processResults: data => data
                        }
                    }).on('select2:select', function(e) {
                        const data = e.params.data || {};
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
                    }).on('select2:clear', function() {
                        $modal.find('#teacher_upazila_display, #teacher_district_display, #teacher_division_display').val('');
                        $modal.find('#teacher_upazila_id, #teacher_district_id, #teacher_division_id').val('');
                    });
                });

                $modal.find('.js-department-select').each(function() {
                    const $select = $(this);
                    if ($select.hasClass('select2-hidden-accessible')) return;
                    $select.select2({
                        dropdownParent: $modal,
                        width: '100%',
                        placeholder: $select.data('placeholder') || 'Select Department',
                        allowClear: true,
                        ajax: {
                            url: DEPARTMENT_SELECT2_URL,
                            dataType: 'json',
                            delay: 200,
                            data: params => ({ q: params.term || '' }),
                            processResults: data => data
                        }
                    });
                });

                $modal.find('.js-subject-select').each(function() {
                    const $select = $(this);
                    if ($select.hasClass('select2-hidden-accessible')) return;
                    $select.select2({
                        dropdownParent: $modal,
                        width: '100%',
                        placeholder: $select.data('placeholder') || 'Select Subject(s)',
                        allowClear: true,
                        tags: false
                    });
                });

                $modal.find('.js-class-select').each(function() {
                    const $select = $(this);
                    if ($select.hasClass('select2-hidden-accessible')) return;
                    $select.select2({
                        dropdownParent: $modal,
                        width: '100%',
                        placeholder: $select.data('placeholder') || 'Select Class(es)',
                        allowClear: true,
                        tags: false
                    });
                });

                // Convenience: pre-fill selected institution & location from assign_specimen form
                const curInstId = $('#specimenInstitutionSelect').val();
                const curInstName = $('#specimenInstitutionSelect option:selected').text() || $('#specimenInstitutionName').val();
                if (curInstId && curInstName && $instSelect.length) {
                    $instSelect.first().append(new Option(curInstName, curInstId, true, true)).trigger('change.select2');
                    $modal.find('#teacher_upazila_display').val($('#specimenUpazilaSelect option:selected').text() || '');
                    $modal.find('#teacher_district_display').val($('#specimenDistrictDisplay').val() || '');
                    $modal.find('#teacher_division_display').val($('#specimenDivisionDisplay').val() || '');
                    $modal.find('#teacher_upazila_id').val($('#specimenHiddenUpazilaId').val() || '');
                    $modal.find('#teacher_district_id').val($('#specimenHiddenDistrictId').val() || '');
                    $modal.find('#teacher_division_id').val($('#specimenHiddenDivisionId').val() || '');
                    if (!$('#specimenTeacherPhoneSelect').val() && $('#specimenAddress').val()) {
                        $modal.find('textarea[name="address"]').val($('#specimenAddress').val());
                    }
                }
            },

            onTeacherCreated: function(res) {
                if (!res || !res.ok || !res.id) return;

                let teacherText = res.phone || 'No Phone';
                if (res.teacher_name) teacherText += ' (' + res.teacher_name + ')';
                if (res.institution_name) teacherText += ' - ' + res.institution_name;

                const $teacher = $('#specimenTeacherPhoneSelect');
                $teacher.find('option[value="' + res.id + '"]').remove();
                $teacher.append(new Option(teacherText, res.id, true, true)).trigger('change.select2');
                $('#specimenTeacherName').val(res.teacher_name || '');

                if (res.institution_id) {
                    const $inst = $('#specimenInstitutionSelect');
                    $inst.find('option[value="' + res.institution_id + '"]').remove();
                    $inst.append(new Option(res.institution_name || '', res.institution_id, true, true)).trigger('change.select2');
                    $('#specimenInstitutionName').val(res.institution_name || '');
                    detectInstType(res.institution_name || '');
                }

                applySpecimenLocation(res);

                if (res.address) {
                    $('#specimenAddress').val(res.address);
                }
            }
        };

        // Support nested "+ Add Institution" inside the Teacher Create Modal on assign_specimen pages
        if (INSTITUTION_CREATE_MODAL_URL) {
            $(document).off('click.specimenQuickAddInst', '#AjaxModal .js-quick-add-institution')
                .on('click.specimenQuickAddInst', '#AjaxModal .js-quick-add-institution', function(e) {
                    e.preventDefault();
                    const $triggerBtn = $(this);
                    const origBtnHtml = $triggerBtn.html();
                    const $parentModal = $('#AjaxModal');
                    const $targetSelect = $parentModal.find('.js-institution-select').first();
                    const $secModal = $('#secondaryAjaxModal');
                    const $content = $secModal.find('.modal-content');

                    $triggerBtn.prop('disabled', true).html(
                        '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Loading...'
                    );

                    $.ajax({
                        url: INSTITUTION_CREATE_MODAL_URL,
                        type: 'GET'
                    }).done(function(html) {
                        $triggerBtn.prop('disabled', false).html(origBtnHtml);
                        $content.html(html);
                        $secModal.modal('show');

                        initModalUpazilaSelect($secModal, INSTITUTION_UPAZILA_URL);

                        $secModal.find('form').off('submit.specimenQuickAdd').on('submit.specimenQuickAdd', function(subEvt) {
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
                                    const instText = (res.institution_name || $form.find('#institution_name').val() || 'Institution')
                                        + (res.code ? ` (${res.code})` : '');

                                    $targetSelect.append(new Option(instText, res.id, true, true)).trigger('change');

                                    $parentModal.find('#teacher_upazila_display').val(res.upazila_name || '');
                                    $parentModal.find('#teacher_district_display').val(res.district_name || '');
                                    $parentModal.find('#teacher_division_display').val(res.division_name || '');
                                    $parentModal.find('#teacher_upazila_id').val(res.upazila_id || '');
                                    $parentModal.find('#teacher_district_id').val(res.district_id || '');
                                    $parentModal.find('#teacher_division_id').val(res.division_id || '');

                                    const $addrField = $parentModal.find('textarea[name="address"]');
                                    if (!$addrField.val() && res.address) {
                                        $addrField.val(res.address);
                                    }

                                    if (window.Swal) {
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Institution Added!',
                                            text: `${instText} has been created and selected.`,
                                            timer: 1400,
                                            showConfirmButton: false
                                        });
                                    }
                                } else {
                                    $submitBtn.prop('disabled', false);
                                    window.Swal && Swal.fire({ icon: 'error', title: 'Error', text: res?.msg || 'Could not save institution.' });
                                }
                            }).fail(function(xhr) {
                                $submitBtn.prop('disabled', false);
                                if (xhr.status === 422 && xhr.responseJSON?.errors) {
                                    const errors = xhr.responseJSON.errors;
                                    Object.keys(errors).forEach(key => {
                                        const $errDiv = $form.find(`.${key}-error`);
                                        if ($errDiv.length) $errDiv.text(errors[key][0]).show();
                                        $form.find(`[name="${key}"]`).addClass('is-invalid');
                                    });
                                } else {
                                    window.Swal && Swal.fire({
                                        icon: 'error',
                                        title: 'Failed',
                                        text: xhr.responseJSON?.message || 'Failed to save institution.'
                                    });
                                }
                            });
                        });
                    }).fail(function() {
                        $triggerBtn.prop('disabled', false).html(origBtnHtml);
                        window.Swal && Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Failed to load institution form.'
                        });
                    });
                });

            $('#secondaryAjaxModal').off('shown.bs.modal.specimenStack').on('shown.bs.modal.specimenStack', function() {
                $('.modal-backdrop').last().css('z-index', 1058);
            }).off('hidden.bs.modal.specimenStack').on('hidden.bs.modal.specimenStack', function() {
                if ($('#AjaxModal').is(':visible') || $('.modal.show').length) {
                    $('body').addClass('modal-open');
                }
            });
        }
    })();
</script>
