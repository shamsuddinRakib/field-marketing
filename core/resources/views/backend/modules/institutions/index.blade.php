@extends('backend.layouts.master')

@section('meta')
  <title>Institutions</title>
@endsection

@section('content')
  <style>
    .institution-filters-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        transition: all 0.2s ease-in-out;
    }
    .institution-col-filter {
        height: 38px !important;
        font-size: 13px !important;
        padding: 6px 12px !important;
        border-radius: 6px !important;
        border: 1px solid #d1d5db !important;
        background-color: #ffffff !important;
        width: 100% !important;
        transition: all 0.15s ease-in-out;
    }
    .institution-col-filter:focus {
        border-color: #487fff !important;
        outline: 0 !important;
        box-shadow: 0 0 0 3px rgba(72, 127, 255, 0.15) !important;
        background-color: #ffffff !important;
    }
    .institution-col-filter::placeholder {
        color: #94a3b8 !important;
        font-size: 12px !important;
    }
    .institution-col-filter:not(:placeholder-shown) {
        border-color: #487fff !important;
        background-color: #f0f7ff !important;
        font-weight: 500;
    }
    .institution-reset-btn {
        height: 38px !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        border: 1px solid #fca5a5 !important;
        color: #ef4444 !important;
        background-color: #fff5f5 !important;
        transition: all 0.2s ease-in-out !important;
    }
    .institution-reset-btn:hover {
        background-color: #ef4444 !important;
        border-color: #ef4444 !important;
        color: #ffffff !important;
        box-shadow: 0 4px 10px rgba(239, 68, 68, 0.25) !important;
        transform: translateY(-1px);
    }
    .institution-reset-btn:active {
        transform: translateY(0);
    }
  </style>
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
    <div>
      <h6 class="fw-semibold mb-0">Institution List</h6>
      <p class="m-0">Manage Institutions</p>
    </div>
    <ul class="d-flex align-items-center gap-2">
      <li class="fw-medium">
        <a href="{{ route('backend.dashboard') }}" class="d-flex align-items-center gap-1 hover-text-primary">
          <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon> Dashboard
        </a>
      </li>
      <li>-</li>
      <li class="fw-medium">Institutions</li>
    </ul>
  </div>

  <div class="card basic-data-table">
    <div class="card-header d-flex align-items-center justify-content-between">
      <h5 class="card-title mb-0">Institution List</h5>
      <div class="actions-bar d-flex align-items-center gap-2 flex-wrap">
        <div class="search-set me-2"><div id="tableSearch" class="search-input"></div></div>
        <ul class="table-top-head list-unstyled d-flex align-items-center gap-2 mb-0">
          @include('backend.include.buttons')
        </ul>
        @if(auth()->user()->canDo('institution.institutions.store') || auth()->user()->isSuper())
          <button type="button" class="btn btn-outline-success btn-sm px-12 py-8 radius-8 d-flex align-items-center gap-2 AjaxModal"
              data-ajax-modal="{{ route('institution.institutions.importModal') }}" data-size="lg">
            <iconify-icon icon="lucide:file-spreadsheet" class="text-xl"></iconify-icon>Import Excel
          </button>
          <button type="button" class="btn btn-primary btn-sm px-12 py-8 radius-8 d-flex align-items-center gap-2 AjaxModal"
              data-ajax-modal="{{ Route::has('institution.institutions.createModal') ? route('institution.institutions.createModal') : '#' }}" data-size="lg"
              data-onload="InstitutionsIndex.onLoad" data-onsuccess="InstitutionsIndex.onSaved">
            <iconify-icon icon="ic:baseline-plus" class="text-xl"></iconify-icon>Add Institution
          </button>
        @endif
      </div>
    </div>
    <div class="card-body">
      <table class="table bordered-table table-scroll mb-0 AjaxDataTable" id="institutionsTable"
        data-bulk-delete-url="{{ route('institution.institutions.bulkDestroy') }}" style="width:100%">
        <thead>
          <tr>
            <th style="width:60px">
              <div class="form-check style-check d-flex align-items-center">
                <input class="form-check-input" type="checkbox" id="select-all">
                <label class="form-check-label">S.L</label>
              </div>
            </th>
            <th>Institution Name</th>
            <th>Code</th>
            <th>Email</th>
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
      <div id="institutionFiltersBox" class="institution-filters-card p-16 radius-8 bg-neutral-50 border border-neutral-200 mt-16 mb-12">
        <div class="d-flex align-items-center justify-content-between mb-12">
          <div class="d-flex align-items-center gap-2">
            <span class="d-inline-flex align-items-center justify-content-center w-28-px h-28-px bg-warning-500 text-primary-600 radius-6">
              <iconify-icon icon="solar:filter-bold-duotone" class="text-base"></iconify-icon>
            </span>
            <span class="fw-semibold text-sm text-neutral-800">Quick Column Filters</span>
            <span class="badge bg-primary-50 text-primary-600 border border-primary-200 text-xs px-8 py-2 radius-4 d-none" id="activeInstitutionFilterBadge">
              <span id="activeInstitutionFilterCount">0</span> Filter Active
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
            <div class="position-relative">
              <input type="search" class="form-control form-control-sm institution-col-filter radius-6"
                  data-col="upazila" placeholder="Filter Upazila..." title="Filter by Upazila">
            </div>
          </div>
          <div class="col-xl-3 col-lg-3 col-md-4 col-sm-6">
            <label class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
              <iconify-icon icon="solar:city-bold-duotone" class="text-primary-600 text-sm"></iconify-icon>
              District
            </label>
            <div class="position-relative">
              <input type="search" class="form-control form-control-sm institution-col-filter radius-6"
                  data-col="district" placeholder="Filter District..." title="Filter by District">
            </div>
          </div>
          <div class="col-xl-2 col-lg-2 col-md-4 col-sm-6">
            <label class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
              <iconify-icon icon="solar:global-bold-duotone" class="text-primary-600 text-sm"></iconify-icon>
              Division
            </label>
            <div class="position-relative">
              <input type="search" class="form-control form-control-sm institution-col-filter radius-6"
                  data-col="division" placeholder="Filter Division..." title="Filter by Division">
            </div>
          </div>
          <div class="col-xl-2 col-lg-2 col-md-6 col-sm-6">
            <label class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
              <iconify-icon icon="solar:check-circle-bold-duotone" class="text-primary-600 text-sm"></iconify-icon>
              Status
            </label>
            <div class="position-relative">
              <select class="form-select form-select-sm institution-col-filter radius-6" data-col="status" title="Filter by Status">
                <option value="">All Status</option>
                <option value="1">Active</option>
                <option value="0">Inactive</option>
              </select>
            </div>
          </div>
          <div class="col-xl-2 col-lg-2 col-md-6 col-sm-6">
            <label class="form-label d-none d-md-block text-xs text-transparent mb-1">Action</label>
            <button type="button" class="btn btn-outline-danger btn-sm radius-6 w-100 d-inline-flex align-items-center justify-content-center gap-2 institution-reset-btn" id="btnResetInstitutionFilters" title="Clear all column filters">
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
    var DATATABLE_URL = "{{ Route::has('institution.institutions.list.ajax') ? route('institution.institutions.list.ajax') : url('institution/institutions/list') }}";

    window.InstitutionsIndex = {
      onLoad: function($modal) {
        $modal.find('form').each(function() {
          const $form = $(this);
          const $division = $form.find('[name="division_id"]');
          const $district = $form.find('[name="district_id"]');
          const $upazila = $form.find('.js-upazila-select');
          const isDivisionSelect = $division.is('select');
          const isDistrictSelect = $district.is('select');
          let syncing = false;

          // Cache all district options for division filtering (edit mode)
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
                if (String($opt.data('division-id') || '') !== divVal) $opt.remove();
              });
            }
            $district.val(curVal);
          }

          function setDivisionAndDistrict(districtId, divisionId, districtName, divisionName) {
            syncing = true;
            try {
              if (isDistrictSelect) {
                // Ensure option exists (upazila may belong to district filtered out)
                if (districtId && !$district.find('option[value="' + districtId + '"]').length && $allDistrictOptions) {
                  const $missing = $allDistrictOptions.filter('option[value="' + districtId + '"]');
                  if ($missing.length) $district.append($missing.clone());
                }
                $district.val(districtId || '');
                $district.trigger('change.select2');
              } else {
                $form.find('[name="district_id"]').val(districtId || '');
                $form.find('[name="district_name"]').val(districtName || '');
              }
              if (isDivisionSelect) {
                $division.val(divisionId || '');
                $division.trigger('change.select2');
                filterDistricts();
                // Re-assert district after filtering (filter keeps current)
                if (isDistrictSelect && districtId) $district.val(districtId);
              } else {
                $form.find('[name="division_id"]').val(divisionId || '');
                $form.find('[name="division_name"]').val(divisionName || '');
              }
            } finally {
              syncing = false;
            }
          }

          // Division -> filter districts + clear mismatched district/upazila
          if (isDivisionSelect) {
            $division.off('change.institution').on('change.institution', function() {
              if (syncing) return;
              const divVal = String($division.val() || '');
              if (isDistrictSelect) {
                const selDiv = String($district.find('option:selected').data('division-id') || '');
                if ($district.val() && divVal !== '' && selDiv !== '' && selDiv !== divVal) {
                  $district.val('');
                }
                filterDistricts();
              }
              // Changing division invalidates upazila selection
              if ($upazila.val() && $district.val() === '') {
                $upazila.val(null).trigger('change');
              } else if ($upazila.val()) {
                // Keep upazila only if user re-confirms; safest: clear it so it can be re-picked under new division
                // Do not force-clear if upazila already matches - backend will validate on save.
              }
            });
            filterDistricts();
          }

          // District -> auto-set division + clear upazila (must re-pick under new district)
          if (isDistrictSelect) {
            $district.off('change.institution').on('change.institution', function() {
              if (syncing) return;
              const $sel = $district.find('option:selected');
              const divId = $sel.data('division-id');
              if (isDivisionSelect && divId !== undefined && divId !== '') {
                syncing = true;
                try { $division.val(String(divId)); } finally { syncing = false; }
              } else if (isDivisionSelect && !$district.val()) {
                // District cleared: keep division as-is so user can pick another district
              }
              if ($upazila.val()) {
                $upazila.val(null).trigger('change');
              }
            });
          }

          // Upazila select2 (searchable, filtered by current district/division)
          $upazila.each(function() {
            const $select = $(this);
            if ($select.hasClass('select2-hidden-accessible')) return;
            $select.select2({
              dropdownParent: $modal,
              width: '100%',
              placeholder: 'Select upazila',
              allowClear: true,
              ajax: {
                url: "{{ Route::has('institution.institutions.upazilas.select2') ? route('institution.institutions.upazilas.select2') : (Route::has('marketing-representative.marketing-representatives.upazilas.select2') ? route('marketing-representative.marketing-representatives.upazilas.select2') : url('marketing-representative/marketing-representatives/upazilas-select2')) }}",
                dataType: 'json',
                delay: 200,
                data: params => ({
                  q: params.term || ''
                }),
                processResults: data => data
              }
            }).on('select2:select', function(e) {
              const item = e.params.data || {};
              setDivisionAndDistrict(item.district_id, item.division_id, item.district_name, item.division_name);
            }).on('select2:clear select2:unselect', function() {
              // In create mode (readonly auto fields) clear the auto values.
              // In edit mode (editable selects) keep division/district so they stay changeable.
              if (!isDistrictSelect) $form.find('[name="district_id"], [name="district_name"]').val('');
              if (!isDivisionSelect) $form.find('[name="division_id"], [name="division_name"]').val('');
            });
          });
        });
      },
      onSaved: function(res) {
        $('.AjaxDataTable').DataTable().ajax.reload(null, false);
        if (window.Swal) Swal.fire({ icon: 'success', title: 'Saved', text: res?.msg || 'Saved', timer: 1000, showConfirmButton: false });
      }
    };

    $(document).on('click', '.btn-institution-delete', function(e) {
      e.preventDefault();
      const url = $(this).data('url');
      const remove = function() {
        $.ajax({ url: url, type: 'POST', dataType: 'json', data: { _method: 'DELETE', _token: '{{ csrf_token() }}' } })
          .done(function(res) {
            $('.AjaxDataTable').DataTable().ajax.reload(null, false);
            if (window.Swal) Swal.fire({ icon: 'success', title: 'Deleted', text: res?.msg || 'Deleted', timer: 1000, showConfirmButton: false });
          }).fail(function() { if (window.Swal) Swal.fire({ icon: 'error', title: 'Failed', text: 'Delete failed' }); });
      };
      if (window.Swal) {
        Swal.fire({ icon: 'warning', title: 'Delete institution?', text: 'This action cannot be undone.', showCancelButton: true, confirmButtonText: 'Yes, delete', confirmButtonColor: '#d33' }).then(function(result) {
          if (result.isConfirmed) remove();
        });
      } else if (confirm('Delete this institution?')) remove();
    });

    // =========================================================================
    // COLUMN-WISE LIVE SEARCH FILTERS (Positioned below table, above pagination)
    // =========================================================================
    function positionInstitutionFilters() {
      const $box = $('#institutionFiltersBox');
      const $dtBottom = $('#institutionsTable_wrapper .dt-bottom');
      if ($dtBottom.length && $box.length) {
        if (!$box.next().is($dtBottom)) {
          $box.insertBefore($dtBottom);
        }
      }
    }

    function updateInstitutionFilterBadge() {
      let activeCount = 0;
      $('.institution-col-filter').each(function() {
        if (($(this).val() || '').trim() !== '') {
          activeCount++;
        }
      });
      const $badge = $('#activeInstitutionFilterBadge');
      const $count = $('#activeInstitutionFilterCount');
      if (activeCount > 0) {
        $count.text(activeCount);
        $badge.removeClass('d-none');
      } else {
        $badge.addClass('d-none');
      }
    }

    // Position filters above pagination on DataTables init / draw / ready
    $(document).on('init.dt draw.dt', function() {
      positionInstitutionFilters();
    });
    $(document).ready(function() {
      positionInstitutionFilters();
      setTimeout(positionInstitutionFilters, 150);
    });

    // Pass filter parameters on every DataTables AJAX call
    $('.AjaxDataTable').on('preXhr.dt', function(e, settings, data) {
      data.filter_upazila  = ($('.institution-col-filter[data-col="upazila"]').val() || '').trim();
      data.filter_district = ($('.institution-col-filter[data-col="district"]').val() || '').trim();
      data.filter_division = ($('.institution-col-filter[data-col="division"]').val() || '').trim();
      data.filter_status   = ($('.institution-col-filter[data-col="status"]').val() || '').trim();
    });

    // Debounced live typing search (350ms)
    let institutionFilterTimer;
    $(document).on('input keyup change search', '.institution-col-filter', function(e) {
      updateInstitutionFilterBadge();
      clearTimeout(institutionFilterTimer);
      institutionFilterTimer = setTimeout(function() {
        $('.AjaxDataTable').DataTable().ajax.reload();
      }, 350);
    });

    // Clear all column filters
    $(document).on('click', '#btnResetInstitutionFilters', function(e) {
      e.preventDefault();
      $('.institution-col-filter').val('');
      updateInstitutionFilterBadge();
      $('.AjaxDataTable').DataTable().ajax.reload();
    });
  </script>
@endsection
