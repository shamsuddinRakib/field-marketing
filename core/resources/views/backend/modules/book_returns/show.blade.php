@extends('backend.layouts.master')

@section('meta')
    <title>Book Return Details #{{ $bookReturn->id }}</title>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-1">Book Return Details #{{ $bookReturn->id }}</h6>
            <p class="text-sm text-secondary-light mb-0">View returned books &amp; inventory adjustment summary</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('book-return.book-returns.index') }}"
                class="btn btn-outline-secondary btn-sm px-12 py-8 radius-8 d-inline-flex align-items-center gap-1">
                <iconify-icon icon="lucide:arrow-left"></iconify-icon> Back to List
            </a>
            @if ($bookReturn->status !== 'received' && auth()->user()->canDo('book-return.book-returns.edit'))
                <a href="#"
                    class="btn btn-primary btn-sm px-12 py-8 radius-8 d-inline-flex align-items-center gap-1 AjaxModal"
                    data-ajax-modal="{{ route('book-return.book-returns.editModal', $bookReturn->id) }}" data-size="xl"
                    data-onload="BookReturnsIndex.onLoad" data-onsuccess="BookReturnsIndex.onSaved">
                    <iconify-icon icon="lucide:edit"></iconify-icon> Edit
                </a>
            @endif
        </div>
    </div>

    @php
        $itemsList = $returnItems ?? collect([$bookReturn]);
        $totalQty = (int) $itemsList->sum('returned_quantity');
        $specimenQty = (int) $itemsList->where('return_type', 'specimen')->sum('returned_quantity');
        $saleQty = (int) $itemsList->where('return_type', 'sale')->sum('returned_quantity');
    @endphp

    {{-- Report-Style KPI Summary Cards --}}
    <div class="row g-3 mb-24">
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-none border bg-gradient-start-1 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Representative</p>
                            <h6 class="mb-0 fw-bold">{{ $bookReturn->representative?->user?->name ?? 'N/A' }}</h6>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-cyan rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="mdi:account-tie-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Employee ID: {{ $bookReturn->representative?->employee_id ?? 'N/A' }}
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card shadow-none border bg-gradient-start-2 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Returned Items</p>
                            <h5 class="mb-0 fw-bold">{{ $itemsList->count() }}</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-purple rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:cart-large-minimalistic-outline"
                                class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Specimen: {{ $specimenQty }} &bull; Sale: {{ $saleQty }}
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card shadow-none border bg-gradient-start-4 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Total Returned Qty</p>
                            <h5 class="mb-0 fw-bold text-success-main">{{ $totalQty }}</h5>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-success-main rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:book-bookmark-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Status:
                        @if ($bookReturn->status === 'received')
                            <span class="text-success-main fw-semibold">Received</span>
                        @elseif ($bookReturn->status === 'partial')
                            <span class="text-info-main fw-semibold">Partially Returned</span>
                        @elseif ($bookReturn->status === 'rejected')
                            <span class="text-danger-main fw-semibold">Rejected</span>
                        @else
                            <span class="text-warning-main fw-semibold">Pending</span>
                        @endif
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card shadow-none border bg-gradient-start-3 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Received Info</p>
                            <h6 class="mb-0 fw-bold">{{ $bookReturn->received_date?->format('d M, Y') ?? 'Pending' }}</h6>
                        </div>
                        <div
                            class="w-44-px h-44-px bg-primary rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:calendar-check-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Received By: {{ $bookReturn->received_by ?: '—' }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Simple Returned Books Cart Table --}}
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h6 class="card-title mb-0 fw-semibold">Returned Books</h6>
                @if (!empty($bookReturn->note))
                    <p class="text-xs text-secondary-light mb-0 mt-1">Note: {{ $bookReturn->note }}</p>
                @endif
            </div>
            <div class="text-xs text-secondary-light">
                Created: {{ $bookReturn->created_at?->format('d M, Y h:i A') ?? 'N/A' }}
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table bordered-table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th>Product</th>
                            <th style="width: 160px;">Return Type</th>
                            <th style="width: 140px;" class="text-end">Return Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($itemsList as $idx => $item)
                            <tr>
                                <td>{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</td>
                                <td>
                                    <div class="fw-medium">{{ $item->product?->name ?? 'Product #' . $item->product_id }}
                                    </div>
                                    @if ($item->product?->sku)
                                        <small class="text-secondary-light">SKU: {{ $item->product->sku }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if ($item->return_type === 'sale')
                                        <span
                                            class="badge bg-primary-subtle text-primary-700 border border-primary-subtle text-xs px-10 py-4">Sale
                                            Copy</span>
                                    @else
                                        <span
                                            class="badge bg-info-subtle text-info-700 border border-info-subtle text-xs px-10 py-4">Specimen
                                            Copy</span>
                                    @endif
                                </td>
                                <td class="text-end fw-semibold">{{ (int) $item->returned_quantity }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-16">No returned items found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">Total Return Quantity</th>
                            <th class="text-end fw-bold">{{ $totalQty }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        window.BookReturnsIndex = window.BookReturnsIndex || {};
        window.BookReturnsIndex.onLoad = function($modal) {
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

            $modal.off('click.bookReturnAdd', '#btnAddBookReturnRow').on('click.bookReturnAdd', '#btnAddBookReturnRow',
                function() {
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
                });

            $modal.off('click.bookReturnRemove', '.js-remove-return-row').on('click.bookReturnRemove',
                '.js-remove-return-row',
                function() {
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

            $modal.off('change.bookReturnRep', '.js-representative-select').on('change.bookReturnRep',
                '.js-representative-select',
                function() {
                    $modal.find('.js-product-select').val(null).trigger('change');
                    $modal.find('.js-stock-indicator').hide();
                    $modal.find('.js-return-qty-input').removeAttr('max');
                });

            $modal.off('change.bookReturnType', '.js-return-type-select').on('change.bookReturnType',
                '.js-return-type-select',
                function() {
                    const $row = $(this).closest('.js-return-item-row');
                    const $scope = $row.length ? $row : $modal;
                    $scope.find('.js-product-select').val(null).trigger('change');
                    $scope.find('.js-stock-indicator').hide();
                    $scope.find('.js-return-qty-input').removeAttr('max');
                });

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

            $modal.off('input.bookReturnQty', '.js-return-qty-input').on('input.bookReturnQty', '.js-return-qty-input',
                function() {
                    updateSummary();
                });
        };
        window.BookReturnsIndex.onSaved = function() {
            window.location.reload();
        };
    </script>
@endsection
