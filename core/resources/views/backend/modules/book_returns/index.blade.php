@extends('backend.layouts.master')

@section('meta')
    <title>Book Returns</title>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Book Return List</h6>
            <p class="m-0">Manage book returns</p>
        </div>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="{{ route('backend.dashboard') }}" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon> Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">Book Returns</li>
        </ul>
    </div>

    <div class="card basic-data-table">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="card-title mb-0">Book Return List</h5>
            <div class="actions-bar d-flex align-items-center gap-2 flex-wrap">
                <div class="search-set me-2">
                    <div id="tableSearch" class="search-input"></div>
                </div>
                <ul class="table-top-head list-unstyled d-flex align-items-center gap-2 mb-0">
                    @include('backend.include.buttons')
                </ul>
                @if (auth()->user()->canDo('book-return.book-returns.store'))
                    <button type="button"
                        class="btn btn-primary btn-sm px-12 py-8 radius-8 d-flex align-items-center gap-2 AjaxModal"
                        data-ajax-modal="{{ route('book-return.book-returns.createModal') }}"
                        data-size="xl" data-onload="BookReturnsIndex.onLoad"
                        data-onsuccess="BookReturnsIndex.onSaved">
                        <iconify-icon icon="ic:baseline-plus" class="text-xl"></iconify-icon>Add book return
                    </button>
                @endif
            </div>
        </div>
        <div class="card-body">
            <table class="table bordered-table table-scroll mb-0 AjaxDataTable" id="bookReturnsTable"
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
                        <th>Product Name</th>
                        <th>Return Type</th>
                        <th>Return Quantity</th>
                        <th>Note</th>
                        <th>Status</th>
                        <th>Received By</th>
                        <th>Received Date</th>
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
        var DATATABLE_URL = "{{ route('book-return.book-returns.list.ajax') }}";

        window.BookReturnsIndex = {
            onLoad: function($modal) {
                $modal.find('.js-representative-select').each(function() {
                    const $select = $(this);
                    if ($select.hasClass('select2-hidden-accessible')) $select.select2('destroy');
                    $select.select2({
                        dropdownParent: $modal,
                        width: '100%',
                        placeholder: 'Select representative',
                        allowClear: true,
                        ajax: {
                            url: "{{ route('book-return.book-returns.representatives.select2') }}",
                            dataType: 'json',
                            delay: 200,
                            data: params => ({
                                q: params.term || ''
                            }),
                            processResults: data => data
                        }
                    });
                });

                function updateSummary() {
                    const $rows = $modal.find('.js-return-item-row');
                    if (!$rows.length) return;
                    let totalQty = 0;
                    $rows.each(function() {
                        const val = parseInt($(this).find('.js-return-qty-input').val(), 10);
                        if (!isNaN(val) && val > 0) totalQty += val;
                    });
                    $modal.find('#bookReturnTotalItems').text($rows.length);
                    $modal.find('#bookReturnTotalQty').text(totalQty);
                }

                function reindexRows() {
                    $modal.find('.js-return-item-row').each(function(idx) {
                        $(this).attr('data-index', idx);
                        $(this).find('.js-return-type-select').attr('name', `items[${idx}][return_type]`);
                        $(this).find('.js-product-select').attr('name', `items[${idx}][product_id]`);
                        $(this).find('.js-return-qty-input').attr('name', `items[${idx}][returned_quantity]`);
                    });
                    updateSummary();
                }

                function initProductSelect2For($select) {
                    if ($select.hasClass('select2-hidden-accessible')) $select.select2('destroy');
                    $select.select2({
                        dropdownParent: $modal,
                        width: '100%',
                        placeholder: 'Select product from MR stock',
                        allowClear: true,
                        ajax: {
                            url: "{{ route('product.select2') }}",
                            dataType: 'json',
                            delay: 200,
                            data: function(params) {
                                const $row = $select.closest('.js-return-item-row');
                                const $scope = $row.length ? $row : $modal;
                                return {
                                    q: params.term || '',
                                    user_id: $modal.find('.js-representative-select').val() || '',
                                    copy_type: $scope.find('.js-return-type-select').val() || 'specimen'
                                };
                            },
                            processResults: function(data) {
                                return {
                                    results: Array.isArray(data?.results) ? data.results : []
                                };
                            }
                        }
                    });
                }

                $modal.find('.js-product-select').each(function() {
                    initProductSelect2For($(this));
                });
                updateSummary();

                // Add Item button (multi-row create modal)
                $modal.off('click.bookReturnAdd', '#btnAddBookReturnRow').on('click.bookReturnAdd', '#btnAddBookReturnRow', function() {
                    const $tbody = $modal.find('#bookReturnItemsBody');
                    const idx = $tbody.find('.js-return-item-row').length;
                    const rowHtml = `
                        <tr class="js-return-item-row" data-index="${idx}">
                            <td>
                                <select name="items[${idx}][return_type]" class="form-select form-select-sm radius-8 js-return-type-select" required>
                                    <option value="specimen" selected>Specimen Copy</option>
                                    <option value="sale">Sale Copy</option>
                                </select>
                            </td>
                            <td>
                                <select name="items[${idx}][product_id]" class="form-control form-control-sm radius-8 js-product-select" required></select>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info-subtle text-info-700 border border-info-subtle text-xs px-8 py-4 js-stock-indicator" style="display:none;">
                                    <strong class="js-stock-val">0</strong>
                                </span>
                            </td>
                            <td>
                                <input type="number" name="items[${idx}][returned_quantity]"
                                    class="form-control form-control-sm radius-8 js-return-qty-input"
                                    value="1" min="1" required placeholder="Qty">
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-danger px-8 py-4 js-remove-return-row" title="Remove">&times;</button>
                            </td>
                        </tr>`;
                    const $newRow = $(rowHtml);
                    $tbody.append($newRow);
                    initProductSelect2For($newRow.find('.js-product-select'));
                    updateSummary();

                    const $scrollBox = $modal.find('.book-return-items-scroll');
                    if ($scrollBox.length) {
                        $scrollBox.scrollTop($scrollBox[0].scrollHeight);
                    }
                });

                // Remove Item button
                $modal.off('click.bookReturnRemove', '.js-remove-return-row').on('click.bookReturnRemove', '.js-remove-return-row', function() {
                    const $rows = $modal.find('.js-return-item-row');
                    const $row = $(this).closest('.js-return-item-row');
                    if ($rows.length <= 1) {
                        $row.find('.js-product-select').val(null).trigger('change');
                        $row.find('.js-stock-indicator').hide();
                        $row.find('.js-return-qty-input').val(1).removeAttr('max');
                        updateSummary();
                        return;
                    }
                    const $sel = $row.find('.js-product-select');
                    if ($sel.hasClass('select2-hidden-accessible')) $sel.select2('destroy');
                    $row.remove();
                    reindexRows();
                });

                // When Representative changes, reset all product selections & stock indicators
                $modal.off('change.bookReturnRep', '.js-representative-select').on('change.bookReturnRep', '.js-representative-select', function() {
                    $modal.find('.js-product-select').val(null).trigger('change');
                    $modal.find('.js-stock-indicator').hide();
                    $modal.find('.js-return-qty-input').removeAttr('max');
                });

                // When Return Type changes, reset only that row's product (or modal's product in edit)
                $modal.off('change.bookReturnType', '.js-return-type-select').on('change.bookReturnType', '.js-return-type-select', function() {
                    const $row = $(this).closest('.js-return-item-row');
                    const $scope = $row.length ? $row : $modal;
                    $scope.find('.js-product-select').val(null).trigger('change');
                    $scope.find('.js-stock-indicator').hide();
                    $scope.find('.js-return-qty-input').removeAttr('max');
                });

                // When product is selected, display available stock and cap max return quantity
                $modal.off('select2:select.bookReturn').on('select2:select.bookReturn', '.js-product-select', function(e) {
                    const $row = $(this).closest('.js-return-item-row');
                    const $scope = $row.length ? $row : $modal;
                    const data = e.params?.data;
                    if (data && data.available_stock !== undefined && data.available_stock !== null) {
                        const stock = parseInt(data.available_stock, 10);
                        $scope.find('.js-stock-val').text(stock);
                        $scope.find('.js-stock-indicator').show();
                        $scope.find('.js-return-qty-input').attr('max', stock);
                    } else {
                        $scope.find('.js-stock-indicator').hide();
                        $scope.find('.js-return-qty-input').removeAttr('max');
                    }
                });

                $modal.off('select2:clear.bookReturn').on('select2:clear.bookReturn', '.js-product-select', function() {
                    const $row = $(this).closest('.js-return-item-row');
                    const $scope = $row.length ? $row : $modal;
                    $scope.find('.js-stock-indicator').hide();
                    $scope.find('.js-return-qty-input').removeAttr('max');
                });

                $modal.off('input.bookReturnQty', '.js-return-qty-input').on('input.bookReturnQty', '.js-return-qty-input', function() {
                    updateSummary();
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

        $(document).on('click', '.btn-book-return-delete', function(e) {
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
                    title: 'Delete book return?',
                    text: 'This action cannot be undone.',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete',
                    confirmButtonColor: '#d33'
                }).then(function(result) {
                    if (result.isConfirmed) remove();
                });
            } else if (confirm('Delete this book return?')) remove();
        });
    </script>
@endsection
