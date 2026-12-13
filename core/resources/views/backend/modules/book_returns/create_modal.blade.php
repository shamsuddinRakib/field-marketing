<div class="modal-header py-16 px-24 border-0" data-modal-key="book-return-create">
    <h5 class="modal-title fw-semibold">Add Book Return</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<style>
    @media (min-width: 992px) {
        #AjaxModal .modal-dialog {
            max-width: 960px;
        }
    }

    @media (min-width: 1200px) {
        #AjaxModal .modal-dialog {
            max-width: 1050px;
        }
    }

    .book-return-items-scroll {
        max-height: 320px;
        overflow-y: auto;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    #bookReturnItemsTable {
        min-width: 720px;
    }

    #bookReturnItemsTable thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background-color: #f8f9fa;
    }

    @media (max-width: 575.98px) {
        #AjaxModal .modal-dialog {
            margin: 0.5rem;
            max-width: calc(100% - 1rem);
        }
    }
</style>

<div class="modal-body px-24 py-16">
    <form id="bookReturnCreateForm" action="{{ route('book-return.book-returns.store') }}" method="post"
        data-ajax="true">
        @csrf

        {{-- 1. RETURN INFORMATION --}}
        <div class="card mb-16">
            <div class="card-body">
                <h6 class="mb-12 fw-semibold">Return Information</h6>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label text-sm mb-6">Representative Name <span
                                class="text-danger">*</span></label>
                        <select name="marketing_representative_id"
                            class="form-control form-control-sm radius-8 js-representative-select" required></select>
                        <div class="invalid-feedback d-block marketing_representative_id-error" style="display:none">
                        </div>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label text-sm mb-6">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select form-select-sm radius-8" required>
                            @foreach (\App\Models\backend\BookReturn::STATUSES as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', 'received') === $value)>{{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block status-error" style="display:none"></div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label text-sm mb-6">Received By</label>
                        <input type="text" name="received_by" class="form-control form-control-sm radius-8"
                            value="{{ old('received_by', auth()->user()?->name) }}"
                            placeholder="Who received the books">
                        <div class="invalid-feedback d-block received_by-error" style="display:none"></div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label text-sm mb-6">Received Date</label>
                        <input type="date" name="received_date" class="form-control form-control-sm radius-8"
                            value="{{ old('received_date', date('Y-m-d')) }}">
                        <div class="invalid-feedback d-block received_date-error" style="display:none"></div>
                    </div>

                    <div class="col-12">
                        <label class="form-label text-sm mb-6">Note</label>
                        <input type="text" name="note" class="form-control form-control-sm radius-8"
                            value="{{ old('note') }}" placeholder="Write anything about this return">
                        <div class="invalid-feedback d-block note-error" style="display:none"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. RETURN ITEMS (SCROLLABLE MULTI-ROW BUILDER) --}}
        <div class="card mb-16">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-12">
                    <h6 class="mb-0 fw-semibold">Return Books</h6>
                    <span class="text-xs text-secondary-light">Add one or more Specimen / Sale books</span>
                </div>

                <div class="book-return-items-scroll border rounded">
                    <table class="table table-sm align-middle mb-0" id="bookReturnItemsTable">
                        <thead>
                            <tr>
                                <th style="width: 170px;">Return Type <span class="text-danger">*</span></th>
                                <th>Product (MR In-Hand Stock) <span class="text-danger">*</span></th>
                                <th style="width: 90px;" class="text-center">In-Hand</th>
                                <th style="width: 120px;">Return Qty <span class="text-danger">*</span></th>
                                <th style="width: 56px;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="bookReturnItemsBody">
                            <tr class="js-return-item-row" data-index="0">
                                <td>
                                    <select name="items[0][return_type]"
                                        class="form-select form-select-sm radius-8 js-return-type-select" required>
                                        <option value="specimen" selected>Specimen Copy</option>
                                        <option value="sale">Sale Copy</option>
                                    </select>
                                </td>
                                <td>
                                    <select name="items[0][product_id]"
                                        class="form-control form-control-sm radius-8 js-product-select"
                                        required></select>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-info-subtle text-info-700 border border-info-subtle text-xs px-8 py-4 js-stock-indicator" style="display:none;">
                                        <strong class="js-stock-val">0</strong>
                                    </span>
                                </td>
                                <td>
                                    <input type="number" name="items[0][returned_quantity]"
                                        class="form-control form-control-sm radius-8 js-return-qty-input" value="1"
                                        min="1" required placeholder="Qty">
                                </td>
                                <td class="text-center">
                                    <button type="button"
                                        class="btn btn-sm btn-outline-danger px-8 py-4 js-remove-return-row"
                                        title="Remove">
                                        &times;
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="invalid-feedback d-block items-error mt-2" style="display:none"></div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-12">
                    <div class="d-flex align-items-center gap-3 text-sm">
                        <span>Total Items: <strong id="bookReturnTotalItems">1</strong></span>
                        <span>Total Return Qty: <strong id="bookReturnTotalQty">1</strong></span>
                    </div>
                    <button type="button" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1"
                        id="btnAddBookReturnRow">
                        + Add Item
                    </button>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-end gap-3 mt-12">
            <button type="button" class="btn border border-danger-600 text-danger-600 px-32 py-10 radius-8"
                data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary px-40 py-10 radius-8">Save Book Return</button>
        </div>
    </form>
</div>
