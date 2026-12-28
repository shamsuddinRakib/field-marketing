@extends('backend.layouts.master')

@section('meta')
    <title>Products</title>
@endsection

@section('content')
    <style>
        .product-filters-card {
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        #productFiltersBox .select2-container {
            width: 100% !important;
        }
        #productFiltersBox .select2-container .select2-selection--single {
            height: 38px !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 8px !important;
            background-color: #ffffff !important;
            display: flex !important;
            align-items: center !important;
            padding-left: 10px !important;
            padding-right: 28px !important;
            transition: all 0.15s ease-in-out !important;
        }
        #productFiltersBox .select2-container .select2-selection--single .select2-selection__rendered {
            line-height: 36px !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            font-size: 13px !important;
            color: #334155 !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
        }
        #productFiltersBox .select2-container .select2-selection--single .select2-selection__placeholder {
            color: #94a3b8 !important;
        }
        #productFiltersBox .select2-container .select2-selection--single .select2-selection__arrow {
            height: 36px !important;
            right: 6px !important;
            top: 1px !important;
        }
        #productFiltersBox .select2-container .select2-selection--single .select2-selection__clear {
            position: absolute !important;
            right: 22px !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            font-size: 15px !important;
            color: #94a3b8 !important;
            cursor: pointer !important;
            line-height: 1 !important;
        }
        #productFiltersBox .select2-container .select2-selection--single .select2-selection__clear:hover {
            color: #dc2626 !important;
        }
        #productFiltersBox .select2-container--default.select2-container--focus .select2-selection--single,
        #productFiltersBox .select2-container--default.select2-container--open .select2-selection--single {
            border-color: #487fff !important;
            box-shadow: 0 0 0 3px rgba(72, 127, 255, 0.15) !important;
            outline: 0 !important;
        }
        #productFiltersBox .select2-results__option[aria-disabled="true"] {
            display: none !important;
        }
        #productFiltersBox .select2-dropdown {
            border-color: #cbd5e1 !important;
            border-radius: 8px !important;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.1) !important;
        }
        .product-reset-btn {
            height: 32px !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            border: 1px solid #fca5a5 !important;
            color: #ef4444 !important;
            background-color: #fff5f5 !important;
            transition: all 0.2s ease-in-out !important;
        }
        .product-reset-btn:hover {
            background-color: #ef4444 !important;
            border-color: #ef4444 !important;
            color: #ffffff !important;
            box-shadow: 0 4px 10px rgba(239, 68, 68, 0.22) !important;
        }
    </style>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Product List</h6>
            <p class="m-0">Manage products</p>
        </div>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="#" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon> Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">Products</li>
        </ul>
    </div>

    <div class="card basic-data-table">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="card-title mb-0">Datatables</h5>
            <div class="actions-bar d-flex align-items-center gap-2 flex-wrap">
                <div class="search-set me-2">
                    <div id="tableSearch" class="search-input"></div>
                </div>

                <ul class="table-top-head list-unstyled d-flex align-items-center gap-2 mb-0">
                    @include('backend.include.buttons')
                </ul>

                {{-- data-ajax-modal="{{ route('product.products.createModal') }}"   --}}
                @perm('product.products.store')
                    {{-- <button class="d-flex btn btn-dark btn-sm px-12  radius-8 AjaxModal" data-size="lg"
                        data-onsuccess="BranchesIndex.onSaved" data-ajax-modal="{{ route('product.import_csv') }}">
                        <iconify-icon icon="ic:baseline-plus" class="text-xl"></iconify-icon>Import
                    </button> --}}
                    <a href="{{ route('product.products.create') }}" class="d-flex btn btn-primary btn-sm px-12 py-8 radius-8"
                        data-size="lg" data-onsuccess="BranchesIndex.onSaved">
                        <iconify-icon icon="ic:baseline-plus" class="text-xl"></iconify-icon>
                        Add Product
                    </a>
                @endperm
            </div>
        </div>

        <div class="card-body">
            <!-- Product Filters Bar -->
            <div id="productFiltersBox" class="product-filters-card p-16 mb-20">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-12">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center w-28-px h-28-px bg-primary-600 text-white radius-6">
                            <iconify-icon icon="solar:filter-bold-duotone" class="text-base"></iconify-icon>
                        </span>
                        <span class="fw-semibold text-sm text-neutral-800">Filter Products</span>
                        <span class="badge bg-primary-50 text-primary-600 border border-primary-200 text-xs px-10 py-4 radius-6 d-none" id="productActiveFilterBadge">
                            <span id="productActiveFilterCount">0</span> Active
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-secondary-light text-xs d-none d-md-inline-block">Filter by Category, Subcategory, Year &amp; Edition</span>
                        <button type="button" class="btn btn-sm radius-6 px-12 d-inline-flex align-items-center gap-1 product-reset-btn d-none" id="btnResetProductFilters" title="Clear all product filters">
                            <iconify-icon icon="solar:restart-bold" class="text-sm"></iconify-icon>
                            <span>Reset Filters</span>
                        </button>
                    </div>
                </div>

                <div class="row g-2 g-md-3 align-items-end">
                    <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                        <label class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:folder-with-files-bold-duotone" class="text-primary-600 text-sm"></iconify-icon>
                            Category
                        </label>
                        <select class="form-select form-select-sm product-col-filter product-select2-filter"
                            id="filterProductCategory" data-col="category_id" data-placeholder="All Categories">
                            <option value="">All Categories</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                        <label class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:layers-bold-duotone" class="text-primary-600 text-sm"></iconify-icon>
                            Subcategory
                        </label>
                        <select class="form-select form-select-sm product-col-filter product-select2-filter"
                            id="filterProductSubcategory" data-col="subcategory_id" data-placeholder="All Subcategories">
                            <option value="">All Subcategories</option>
                            @foreach ($subcategories as $sub)
                                <option value="{{ $sub->id }}" data-category-id="{{ $sub->category_id }}">{{ $sub->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                        <label class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:book-2-bold-duotone" class="text-primary-600 text-sm"></iconify-icon>
                            Edition
                        </label>
                        <select class="form-select form-select-sm product-col-filter product-select2-filter"
                            id="filterProductEdition" data-col="edition" data-placeholder="All Editions">
                            <option value="">All Editions</option>
                            @foreach ($editions as $ed)
                                <option value="{{ $ed }}">{{ $ed }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                        <label class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:calendar-bold-duotone" class="text-primary-600 text-sm"></iconify-icon>
                            Publish Year
                        </label>
                        <select class="form-select form-select-sm product-col-filter product-select2-filter"
                            id="filterProductPublishYear" data-col="publish_year" data-placeholder="All Years">
                            <option value="">All Years</option>
                            @foreach ($publishYears as $yr)
                                <option value="{{ $yr }}">{{ $yr }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                        <label class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:diploma-verified-bold-duotone" class="text-primary-600 text-sm"></iconify-icon>
                            Exam Year
                        </label>
                        <select class="form-select form-select-sm product-col-filter product-select2-filter"
                            id="filterProductExamYear" data-col="exam_year" data-placeholder="All Years">
                            <option value="">All Years</option>
                            @foreach ($examYears as $yr)
                                <option value="{{ $yr }}">{{ $yr }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                        <label class="form-label text-xs fw-semibold text-neutral-700 mb-1 d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:check-circle-bold-duotone" class="text-primary-600 text-sm"></iconify-icon>
                            Status
                        </label>
                        <select class="form-select form-select-sm product-col-filter product-select2-filter"
                            id="filterProductStatus" data-col="status" data-placeholder="All Status">
                            <option value="">All Status</option>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>

            <table class="table bordered-table table-scroll mb-0 AjaxDataTable" id="productsTable" style="width:100%">
                <thead>
                    <tr>
                        <th style="width:60px">
                            <div class="form-check style-check d-flex align-items-center">
                                <input class="form-check-input" type="checkbox" id="select-all">
                                <label class="form-check-label">S.L</label>
                            </div>
                        </th>
                        <th>Product Name</th>
                        {{-- <th>Category</th> --}}
                        {{-- <th>Brand</th> --}}
                        <th>Edition</th>
                        <th>Year</th>
                        <th>Price</th>
                        <th>Image</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>


@endsection

@section('script')
    <script>
        var DATATABLE_URL = "{{ route('product.products.list.ajax') }}";

        window.BranchesIndex = {
            onSaved: function(res) {
                // DataTable current page reload
                $('.AjaxDataTable').DataTable().ajax.reload(null, false);
                // Optional: extra toast (আপনার গ্লোবালে আগেই toast দেওয়া আছে, এটা না দিলেও হবে)
                if (window.Swal) Swal.fire({
                    icon: 'success',
                    title: 'Created',
                    text: res?.msg || 'Saved',
                    timer: 1000,
                    showConfirmButton: false
                });
            }
        };


        $(document).on('click', '.btn-product-delete', function(e) {
            e.preventDefault();
            const url = $(this).data('url');

            const doDelete = () => {
                $.ajax({
                    url: url,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        _method: 'DELETE',
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(res) {
                        // DataTable রিলোড (পজিশন ধরে)
                        $('.AjaxDataTable').DataTable().ajax.reload(null, false);
                        if (window.Swal) {
                            Swal.fire({
                                icon: 'success',
                                title: res?.msg || 'Deleted',
                                timer: 1000,
                                showConfirmButton: false
                            });
                        }
                    },
                    error: function(xhr) {
                        if (xhr.status === 422) {
                            const msg = xhr.responseJSON?.msg || 'Cannot delete this product.';
                            Swal && Swal.fire({
                                icon: 'warning',
                                title: 'Blocked',
                                text: msg
                            });
                        } else if (xhr.status === 403) {
                            Swal && Swal.fire({
                                icon: 'warning',
                                title: 'Forbidden',
                                text: xhr.responseJSON?.message || 'Permission denied'
                            });
                        } else {
                            Swal && Swal.fire({
                                icon: 'error',
                                title: 'Failed',
                                text: 'Delete failed'
                            });
                        }
                    }
                });
            };

            if (window.Swal) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Delete product?',
                    text: 'This action cannot be undone.',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete',
                    confirmButtonproduct: '#d33'
                }).then(r => {
                    if (r.isConfirmed) doDelete();
                });
            } else {
                if (confirm('Delete this product?')) doDelete();
            }
        });

        // PRODUCT MULTI-FILTER (Category -> Subcategory cascade, Year, Edition, Status)
        (function() {
            let productFilterTimer = null;
            let isProductFilterSyncing = false;
            const $box = $('#productFiltersBox');

            function initProductSelect2Filters() {
                $('.product-select2-filter').each(function() {
                    const $sel = $(this);
                    if ($sel.hasClass('select2-hidden-accessible')) return;
                    const ph = $sel.data('placeholder') || 'Select...';
                    $sel.select2({
                        dropdownParent: $box,
                        width: '100%',
                        placeholder: ph,
                        allowClear: true
                    });
                });
            }

            function filterSubcategoryOptions(categoryId) {
                const $subSelect = $('#filterProductSubcategory');
                $subSelect.find('option').each(function() {
                    const val = $(this).val();
                    if (!val) {
                        $(this).prop('disabled', false);
                        return;
                    }
                    const optCatId = String($(this).data('category-id') || '');
                    const allow = !categoryId || optCatId === String(categoryId);
                    $(this).prop('disabled', !allow);
                });
            }

            function updateProductFilterBadge() {
                let activeCount = 0;
                $('.product-col-filter').each(function() {
                    if (String($(this).val() || '').trim() !== '') {
                        activeCount++;
                    }
                });
                const $badge = $('#productActiveFilterBadge');
                const $count = $('#productActiveFilterCount');
                const $resetBtn = $('#btnResetProductFilters');

                if (activeCount > 0) {
                    $count.text(activeCount);
                    $badge.removeClass('d-none');
                    $resetBtn.removeClass('d-none');
                } else {
                    $badge.addClass('d-none');
                    $resetBtn.addClass('d-none');
                }
            }

            $(document).ready(function() {
                initProductSelect2Filters();
                updateProductFilterBadge();
            });

            // Category -> filter Subcategory options & clear mismatch
            $(document).on('change', '#filterProductCategory', function() {
                if (isProductFilterSyncing) return;
                const catId = String($(this).val() || '').trim();
                const $subSelect = $('#filterProductSubcategory');

                isProductFilterSyncing = true;
                filterSubcategoryOptions(catId);
                if ($subSelect.find('option:selected').prop('disabled')) {
                    $subSelect.val('').trigger('change.select2');
                } else {
                    $subSelect.trigger('change.select2');
                }
                isProductFilterSyncing = false;
            });

            // Subcategory -> auto-select parent Category if not already set
            $(document).on('change', '#filterProductSubcategory', function() {
                if (isProductFilterSyncing) return;
                const $opt = $(this).find('option:selected');
                const subVal = String($(this).val() || '').trim();
                const parentCatId = String($opt.data('category-id') || '');
                const $catSelect = $('#filterProductCategory');

                if (subVal && parentCatId && String($catSelect.val() || '') !== parentCatId) {
                    isProductFilterSyncing = true;
                    $catSelect.val(parentCatId).trigger('change.select2');
                    filterSubcategoryOptions(parentCatId);
                    isProductFilterSyncing = false;
                }
            });

            // Attach filter params to every DataTables AJAX call
            $(document).on('preXhr.dt', '#productsTable', function(e, settings, data) {
                data.filter_category_id    = String($('#filterProductCategory').val() || '').trim();
                data.filter_subcategory_id = String($('#filterProductSubcategory').val() || '').trim();
                data.filter_edition        = String($('#filterProductEdition').val() || '').trim();
                data.filter_publish_year   = String($('#filterProductPublishYear').val() || '').trim();
                data.filter_exam_year      = String($('#filterProductExamYear').val() || '').trim();
                data.filter_status         = String($('#filterProductStatus').val() || '').trim();
            });

            // Trigger DataTable reload on any filter change
            $(document).on('change', '.product-col-filter', function() {
                if (isProductFilterSyncing) return;
                setTimeout(updateProductFilterBadge, 0);
                clearTimeout(productFilterTimer);
                productFilterTimer = setTimeout(function() {
                    updateProductFilterBadge();
                    $('#productsTable').DataTable().ajax.reload();
                }, 120);
            });

            // Reset all filters
            $(document).on('click', '#btnResetProductFilters', function(e) {
                e.preventDefault();
                isProductFilterSyncing = true;
                $('.product-col-filter').each(function() {
                    $(this).find('option').prop('disabled', false);
                    $(this).val('').trigger('change.select2');
                });
                isProductFilterSyncing = false;
                updateProductFilterBadge();
                $('#productsTable').DataTable().ajax.reload();
            });
        })();
    </script>
@endsection
