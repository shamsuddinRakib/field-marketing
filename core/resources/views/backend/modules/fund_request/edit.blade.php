<div class="modal-header py-16 px-24 border-0" data-modal-key="fund-request-edit">
    <h5 class="modal-title">Edit Fund Request</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<div class="modal-body p-24">
    <form id="fundRequestEditForm" action="{{ route('fund-request.update', $fundRequest->id) }}" method="post"
        data-ajax="true">
        @csrf
        @method('PUT')
        <div class="row">
            <div class="col-md-6 mb-16">
                <label class="form-label text-sm mb-8">Marketing Representative <span
                        class="text-danger">*</span></label>
                <select class="form-control form-control-sm" name="user_id" id="frEditUserSelect"
                    data-placeholder="Select Marketing Representative" required>
                    @if ($fundRequest->user_id)
                        <option value="{{ $fundRequest->user_id }}" selected>
                            {{ optional($fundRequest->user)->name ?? '—' }}</option>
                    @endif
                </select>
                <div class="invalid-feedback d-block user_id-error" style="display:none"></div>
            </div>

            <div class="col-md-6 mb-16">
                <label class="form-label text-sm mb-8">Phone</label>
                <input type="text" name="phone" id="frEditPhone" class="form-control form-control-sm radius-8"
                    value="{{ old('phone', $fundRequest->phone ?? ($fundRequest->user?->phone ?? '')) }}"
                    placeholder="MR Phone">
                <div class="invalid-feedback d-block phone-error" style="display:none"></div>
            </div>

            <div class="col-md-4 mb-16">
                <label class="form-label text-sm mb-8">Upazila</label>
                <select name="upazila_id" id="frEditUpazilaSelect" class="form-control form-control-sm">
                    @if ($fundRequest->upazila)
                        <option value="{{ $fundRequest->upazila->id }}" selected>
                            {{ $fundRequest->upazila->upazila_name }}
                            @if ($fundRequest->district)
                                ({{ $fundRequest->district->district_name }})
                            @endif
                        </option>
                    @endif
                </select>
                <div class="invalid-feedback d-block upazila_id-error" style="display:none"></div>
            </div>

            <div class="col-md-4 mb-16">
                <label class="form-label text-sm mb-8">District</label>
                <input type="text" id="frEditDistrictName" class="form-control form-control-sm radius-8 bg-light"
                    value="{{ $fundRequest->district?->district_name ?? '' }}" placeholder="Auto-filled from upazila"
                    readonly>
                <input type="hidden" name="district_id" id="frEditDistrictId"
                    value="{{ old('district_id', $fundRequest->district_id ?? '') }}">
                <div class="invalid-feedback d-block district_id-error" style="display:none"></div>
            </div>

            <div class="col-md-4 mb-16">
                <label class="form-label text-sm mb-8">Division</label>
                <input type="text" id="frEditDivisionName" class="form-control form-control-sm radius-8 bg-light"
                    value="{{ $fundRequest->division?->name ?? ($fundRequest->division?->bn_name ?? '') }}"
                    placeholder="Auto-filled from upazila" readonly>
                <input type="hidden" name="division_id" id="frEditDivisionId"
                    value="{{ old('division_id', $fundRequest->division_id ?? '') }}">
                <div class="invalid-feedback d-block division_id-error" style="display:none"></div>
            </div>

            <div class="col-md-6 mb-16">
                <label class="form-label text-sm mb-8">Amount <span class="text-danger">*</span></label>
                <input type="number" name="amount" min="1" value="{{ $fundRequest->amount }}"
                    class="form-control form-control-sm radius-8" placeholder="Amount" required>
                <div class="invalid-feedback d-block amount-error" style="display:none"></div>
            </div>

            <div class="col-md-6 mb-16">
                <label class="form-label text-sm mb-8">Note</label>
                <input type="text" name="note" value="{{ $fundRequest->note }}"
                    class="form-control form-control-sm radius-8" placeholder="Note">
                <div class="invalid-feedback d-block note-error" style="display:none"></div>
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-center gap-3 mt-16">
            <button type="button" class="btn border border-danger-600 text-danger-600 px-40 py-11 radius-8"
                data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary px-48 py-12 radius-8">Save</button>
        </div>
    </form>
</div>

<script>
    (function initFundRequestEditModal() {
        if (typeof jQuery === 'undefined' || typeof jQuery.fn.select2 === 'undefined') {
            setTimeout(initFundRequestEditModal, 30);
            return;
        }

        jQuery(function($) {
            const $form = $('#fundRequestEditForm');
            const $modal = $form.closest('.modal');
            const $rep = $('#frEditUserSelect');
            const $upz = $('#frEditUpazilaSelect');

            const fillLocation = function(data) {
                $('#frEditDistrictId').val(data?.district_id || '');
                $('#frEditDistrictName').val(data?.district_name || '');
                $('#frEditDivisionId').val(data?.division_id || '');
                $('#frEditDivisionName').val(data?.division_name || '');
            };

            const clearUpazilaAndLocation = function() {
                $upz.val(null).trigger('change');
                $upz.empty();
                fillLocation(null);
            };

            if ($rep.hasClass('select2-hidden-accessible')) {
                $rep.select2('destroy');
            }
            $rep.select2({
                width: '100%',
                dropdownParent: $modal.length ? $modal : $(document.body),
                placeholder: 'Select Marketing Representative',
                allowClear: true,
                ajax: {
                    url: "{{ route('fund-request.representatives.select2') }}",
                    dataType: 'json',
                    delay: 200,
                    data: function(params) {
                        return {
                            q: params.term || ''
                        };
                    },
                    processResults: function(data) {
                        return {
                            results: data?.results || []
                        };
                    }
                }
            });

            if ($upz.hasClass('select2-hidden-accessible')) {
                $upz.select2('destroy');
            }
            $upz.select2({
                width: '100%',
                dropdownParent: $modal.length ? $modal : $(document.body),
                placeholder: 'Select Assigned Upazila',
                allowClear: true,
                ajax: {
                    url: "{{ route('fund-request.upazilas.select2') }}",
                    dataType: 'json',
                    delay: 200,
                    data: function(params) {
                        return {
                            user_id: $rep.val() || '',
                            q: params.term || ''
                        };
                    },
                    processResults: function(data) {
                        return {
                            results: data?.results || []
                        };
                    }
                }
            });

            $rep.on('select2:select', function(e) {
                const d = e.params.data || {};
                $('#frEditPhone').val(d.phone || '');
                clearUpazilaAndLocation();
                if (d.upazila_id) {
                    const opt = new Option(d.upazila_name || 'Assigned Upazila', d.upazila_id, true,
                        true);
                    $upz.append(opt).trigger('change');
                    fillLocation(d);
                }
            });

            $rep.on('select2:clear', function() {
                $('#frEditPhone').val('');
                clearUpazilaAndLocation();
            });

            $upz.on('select2:select', function(e) {
                fillLocation(e.params.data || {});
            });

            $upz.on('select2:clear', function() {
                fillLocation(null);
            });
        });
    })();
</script>
