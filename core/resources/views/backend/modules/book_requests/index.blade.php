@extends('backend.layouts.master')

@section('meta')
    <title>Book Requests</title>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Book Request List</h6>
            <p class="m-0">Manage book requests</p>
        </div>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="{{ route('backend.dashboard') }}" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon> Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">Book Requests</li>
        </ul>
    </div>

    <div class="card basic-data-table">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="card-title mb-0">Book Request List</h5>
            <div class="actions-bar d-flex align-items-center gap-2 flex-wrap">
                <div class="search-set me-2">
                    <div id="tableSearch" class="search-input"></div>
                </div>
                <ul class="table-top-head list-unstyled d-flex align-items-center gap-2 mb-0">
                    @include('backend.include.buttons')
                </ul>
                @if (auth()->user()->canDo('book-request.book-requests.store'))
                    <a href="{{ route('book-request.book-requests.create') }}"
                        class="btn btn-primary btn-sm px-12 py-8 radius-8 d-flex align-items-center gap-2">
                        <iconify-icon icon="ic:baseline-plus" class="text-xl"></iconify-icon>Add book request
                    </a>
                @endif
            </div>
        </div>
        <div class="card-body">
            <table class="table bordered-table table-scroll mb-0 AjaxDataTable" id="bookRequestsTable"
                style="width:100%">
                <thead>
                    <tr>
                        <th style="width:60px">
                            <div class="form-check style-check d-flex align-items-center">
                                <input class="form-check-input" type="checkbox" id="select-all">
                                <label class="form-check-label">S.L</label>
                            </div>
                        </th>
                        <th>Representative Name</th>
                        <th>Type</th>
                        <th>Product Name</th>
                        <th>Quantity</th>
                        <th>Note</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
@endsection

@section('script')
    <script>
        var DATATABLE_URL = "{{ route('book-request.book-requests.list.ajax') }}";

        function setDistForRow($row, availableQty) {
            const $qty = $row.find('.js-quantity-input, input[type="number"]');
            const $hint = $row.find('.js-dist-hint');
            if (availableQty !== null && availableQty !== undefined && availableQty !== '') {
                availableQty = parseInt(availableQty, 10);
                $qty.attr('max', availableQty);
                if ($hint.length) $hint.text('Available: ' + availableQty);
                const cur = parseInt($qty.val(), 10);
                if (!isNaN(cur) && cur > availableQty) {
                    $qty.val(availableQty);
                }
            } else {
                $qty.removeAttr('max');
                if ($hint.length) $hint.text('');
            }
        }

        function initBookRequestProductSelect($select, $modal) {
            if ($select.hasClass('select2-hidden-accessible')) $select.select2('destroy');
            const $catSelect = $modal.find('#bookRequestCategorySelect');
            const $subcatSelect = $modal.find('#bookRequestSubcategorySelect');
            const currentSubcat = $subcatSelect.val();

            if (!currentSubcat) {
                $select.prop('disabled', true).empty();
                return;
            }

            $select.prop('disabled', false).select2({
                dropdownParent: $modal,
                width: '100%',
                placeholder: 'Select Product',
                allowClear: true,
                ajax: {
                    url: "{{ route('product.select2') }}",
                    dataType: 'json',
                    delay: 250,
                    data: params => ({
                        q: params.term || '',
                        category_id: $catSelect.val(),
                        subcategory_id: $subcatSelect.val()
                    }),
                    processResults: data => ({
                        results: (data.results || []).filter(item => !$modal.find('.js-product-select').not($select)
                            .toArray().some(other => String($(other).val()) === String(item.id)))
                    })
                }
            });
        }

        window.BookRequestsIndex = {
            onLoad: function($modal) {
                $modal.find('.modal-dialog').addClass('modal-dialog-scrollable');
                $modal.off('hidden.bs.modal.bookRequestsScroll').on('hidden.bs.modal.bookRequestsScroll', function() {
                    $(this).find('.modal-dialog').removeClass('modal-dialog-scrollable');
                });
                $modal.find('.js-representative-select').each(function() {
                    const $select = $(this);
                    if ($select.hasClass('select2-hidden-accessible')) $select.select2('destroy');
                    $select.select2({
                        dropdownParent: $modal,
                        width: '100%',
                        placeholder: 'Select representative',
                        allowClear: true,
                        ajax: {
                            url: "{{ route('book-request.book-requests.representatives.select2') }}",
                            dataType: 'json',
                            delay: 200,
                            data: params => ({
                                q: params.term || ''
                            }),
                            processResults: data => data
                        }
                    });
                });

                // Category & Subcategory Cascading
                const $categorySelect = $modal.find('#bookRequestCategorySelect');
                const $subcategorySelect = $modal.find('#bookRequestSubcategorySelect');
                const $btnAddProduct = $modal.find('.btn-add-product');
                const $hint = $modal.find('#bookRequestSelectionHint');
                const subcategoryUrl = "{{ route('subcategory.select2') }}";

                function initSubcategorySelect2() {
                    if ($subcategorySelect.hasClass('select2-hidden-accessible')) {
                        $subcategorySelect.select2('destroy');
                    }
                    $subcategorySelect.empty().append(new Option('', '', true, true));
                    $subcategorySelect.prop('disabled', false).select2({
                        dropdownParent: $modal,
                        width: '100%',
                        placeholder: 'Select Subcategory',
                        allowClear: true,
                        ajax: {
                            url: subcategoryUrl,
                            dataType: 'json',
                            delay: 250,
                            data: function(params) {
                                return {
                                    q: params.term || '',
                                    category_id: $categorySelect.val(),
                                    type: $categorySelect.val()
                                };
                            },
                            processResults: function(data) {
                                return { results: Array.isArray(data?.results) ? data.results : [] };
                            }
                        }
                    });
                }

                function updateAllProductSelects() {
                    const hasSubcategory = !!$subcategorySelect.val();
                    if (hasSubcategory) {
                        $btnAddProduct.prop('disabled', false);
                        $hint.text('Showing products for selected subcategory').removeClass('text-muted').addClass('text-success');
                        $modal.find('.js-product-select').each(function() {
                            initBookRequestProductSelect($(this), $modal);
                        });
                    } else {
                        $btnAddProduct.prop('disabled', true);
                        $hint.text('Please select a Category and Subcategory above to enable products').removeClass('text-success').addClass('text-muted');
                        $modal.find('.js-product-select').each(function() {
                            if ($(this).hasClass('select2-hidden-accessible')) {
                                $(this).select2('destroy');
                            }
                            $(this).empty().prop('disabled', true);
                            setDistForRow($(this).closest('.book-request-product-row'), null);
                        });
                    }
                }

                // Initialize Category Select2
                if ($categorySelect.length && !$categorySelect.hasClass('select2-hidden-accessible')) {
                    $categorySelect.select2({
                        dropdownParent: $modal,
                        width: '100%',
                        placeholder: 'Select Category',
                        allowClear: true,
                        ajax: {
                            url: "{{ route('category.cat.select2') }}",
                            dataType: 'json',
                            delay: 250,
                            data: function(params) {
                                return { q: params.term || '' };
                            },
                            processResults: function(data) {
                                return { results: Array.isArray(data?.results) ? data.results : [] };
                            }
                        }
                    });
                }

                // If Category pre-selected (Edit Modal), initialize subcategory select2
                if ($categorySelect.val()) {
                    if (!$subcategorySelect.hasClass('select2-hidden-accessible')) {
                        $subcategorySelect.prop('disabled', false).select2({
                            dropdownParent: $modal,
                            width: '100%',
                            placeholder: 'Select Subcategory',
                            allowClear: true,
                            ajax: {
                                url: subcategoryUrl,
                                dataType: 'json',
                                delay: 250,
                                data: function(params) {
                                    return {
                                        q: params.term || '',
                                        category_id: $categorySelect.val(),
                                        type: $categorySelect.val()
                                    };
                                },
                                processResults: function(data) {
                                    return { results: Array.isArray(data?.results) ? data.results : [] };
                                }
                            }
                        });
                    }
                }

                $categorySelect.off('change.catCascade').on('change.catCascade', function() {
                    const catId = $(this).val();
                    if (catId) {
                        initSubcategorySelect2();
                    } else {
                        if ($subcategorySelect.hasClass('select2-hidden-accessible')) {
                            $subcategorySelect.select2('destroy');
                        }
                        $subcategorySelect.empty().append(new Option('', '', true, true)).prop('disabled', true);
                    }
                    $modal.find('.js-product-select').val(null).trigger('change');
                    updateAllProductSelects();
                });

                $subcategorySelect.off('change.subCascade').on('change.subCascade', function() {
                    updateAllProductSelects();
                    if (!$(this).val()) {
                        $modal.find('.js-product-select').val(null).trigger('change');
                    }
                });

                $modal.find('.js-product-select').each(function() {
                    initBookRequestProductSelect($(this), $modal);
                });
                $modal.find('.book-request-product-items').each(function() {
                    $(this).data('next-index', $(this).find('.book-request-product-row').length);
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

        $(document).on('click', '.btn-add-product', function() {
            const $modal = $(this).closest('.modal');
            const subcatId = $modal.find('#bookRequestSubcategorySelect').val();
            if (!subcatId) {
                if (window.Swal) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Select Subcategory First',
                        text: 'Please select a Category and Subcategory before adding products.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                }
                return;
            }
            const $items = $(this).siblings('.book-request-product-items');
            const $row = $($('#book-request-product-template').html().trim());
            const index = Number($items.data('next-index') || 0);
            $items.data('next-index', index + 1);
            $row.find('select')
                .attr('name', `product_items[${index}][product_id]`)
                .siblings('.invalid-feedback').addClass(`product_items.${index}.product_id-error`);
            $row.find('input')
                .attr('name', `product_items[${index}][quantity]`)
                .siblings('.invalid-feedback').addClass(`product_items.${index}.quantity-error`);
            $items.append($row);
            initBookRequestProductSelect($row.find('.js-product-select'), $modal);
            $items.find('.btn-remove-product').prop('disabled', false);
        });

        $(document).on('click', '.btn-remove-product', function() {
            const $items = $(this).closest('.book-request-product-items');
            if ($items.find('.book-request-product-row').length <= 1) return;
            $(this).closest('.book-request-product-row').remove();
            if ($items.find('.book-request-product-row').length === 1) {
                $items.find('.btn-remove-product').prop('disabled', true);
            }
        });

        // Block quantity over Dist (must be equal or less)
        $(document).on('input', '.book-request-product-row .js-quantity-input, .book-request-product-row input[type="number"]', function() {
            const $row = $(this).closest('.book-request-product-row');
            const max = parseInt($(this).attr('max'), 10);
            if (isNaN(max)) return;
            const val = parseInt($(this).val(), 10);
            if (!isNaN(val) && val > max) {
                $(this).val(max);
                const $err = $row.find('.invalid-feedback');
                if ($err.length) {
                    $err.text('Quantity cannot exceed available quantity (' + max + ').').show();
                }
                if (window.Swal) {
                    Swal.fire({ icon: 'warning', title: 'Exceeds Available Quantity', text: 'Quantity cannot exceed available (' + max + ').', timer: 1500, showConfirmButton: false });
                }
            }
        });

        // Final guard on submit: do not allow any row over Dist
        $(document).on('submit', 'form[action*="book-requests"]', function(e) {
            let blocked = false;
            $(this).find('.book-request-product-row').each(function() {
                const $qty = $(this).find('.js-quantity-input, input[type="number"]');
                const max = parseInt($qty.attr('max'), 10);
                const val = parseInt($qty.val(), 10);
                if (!isNaN(max) && !isNaN(val) && val > max) {
                    blocked = true;
                    const $err = $(this).find('.invalid-feedback');
                    if ($err.length) $err.text('Quantity cannot exceed available quantity (' + max + ').').show();
                }
            });
            if (blocked) {
                e.preventDefault();
                e.stopImmediatePropagation();
                if (window.Swal) Swal.fire({ icon: 'error', title: 'Blocked', text: 'One or more quantities exceed the available quantity.' });
                return false;
            }
        });

        $(document).on('click', '.btn-book-request-distribute', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const url = $btn.data('url');
            const distributeRequest = function() {
                $btn.prop('disabled', true);
                $.ajax({
                        url: url,
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            _token: '{{ csrf_token() }}'
                        }
                    })
                    .done(function(res) {
                        const $modal = $btn.closest('.modal');
                        if ($modal.length) {
                            $modal.modal('hide');
                        } else {
                            $('#AjaxViewModal').modal('hide');
                        }
                        $('.AjaxDataTable').DataTable().ajax.reload(null, false);
                        if (window.Swal) Swal.fire({
                            icon: 'success',
                            title: 'Distributed',
                            text: res?.msg || 'Books distributed & delivered successfully.',
                            timer: 1400,
                            showConfirmButton: false
                        });
                    }).fail(function(xhr) {
                        $btn.prop('disabled', false);
                        if (window.Swal) Swal.fire({
                            icon: 'error',
                            title: 'Failed',
                            text: xhr?.responseJSON?.msg || 'Distribution failed'
                        });
                    });
            };
            if (window.Swal) {
                Swal.fire({
                    icon: 'question',
                    title: 'Distribute & deliver books?',
                    text: 'This will create a delivered distribution and update MR stock immediately.',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, distribute',
                    confirmButtonColor: '#3085d6'
                }).then(function(result) {
                    if (result.isConfirmed) distributeRequest();
                });
            } else if (confirm('Distribute & deliver these books now?')) distributeRequest();
        });

        $(document).on('click', '.btn-book-request-reject', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const url = $btn.data('url');
            const rejectRequest = function() {
                $.ajax({
                        url: url,
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            _token: '{{ csrf_token() }}'
                        }
                    })
                    .done(function(res) {
                        const $modal = $btn.closest('.modal');
                        if ($modal.length) {
                            $modal.modal('hide');
                        } else {
                            $('#AjaxViewModal').modal('hide');
                        }
                        $('.AjaxDataTable').DataTable().ajax.reload(null, false);
                        if (window.Swal) Swal.fire({
                            icon: 'success',
                            title: 'Cancelled',
                            text: res?.msg || 'Book request cancelled.',
                            timer: 1200,
                            showConfirmButton: false
                        });
                    }).fail(function(xhr) {
                        if (window.Swal) Swal.fire({
                            icon: 'error',
                            title: 'Failed',
                            text: xhr?.responseJSON?.msg || 'Cancel failed'
                        });
                    });
            };
            if (window.Swal) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Cancel book request?',
                    text: 'This will mark the pending request as rejected.',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, cancel request',
                    confirmButtonColor: '#d33'
                }).then(function(result) {
                    if (result.isConfirmed) rejectRequest();
                });
            } else if (confirm('Cancel this book request?')) rejectRequest();
        });

        $(document).on('click', '.btn-book-request-delete', function(e) {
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
                    title: 'Delete book request?',
                    text: 'This action cannot be undone.',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete',
                    confirmButtonColor: '#d33'
                }).then(function(result) {
                    if (result.isConfirmed) remove();
                });
            } else if (confirm('Delete this book request?')) remove();
        });
    </script>
@endsection
