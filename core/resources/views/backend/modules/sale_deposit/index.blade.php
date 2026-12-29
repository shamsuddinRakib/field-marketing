@extends('backend.layouts.master')

@section('meta')
    <title>Sale Amount Deposit | {{ config('app.name', 'Field Marketing') }}</title>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-1">Sale Amount Deposit (Spot Sale Cash to Admin)</h6>
            <p class="text-sm text-secondary-light mb-0">
                Record and manage spot sale cash collection deposits submitted by marketing representatives to admin.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('spot-sales.index') }}"
                class="btn btn-outline-secondary btn-sm px-12 py-8 radius-8 d-inline-flex align-items-center gap-1">
                <iconify-icon icon="solar:arrow-left-outline" class="text-lg"></iconify-icon>
                Back to Spot Sales
            </a>
            <a href="{{ route('report.sale-amounts.index') }}"
                class="btn btn-outline-primary btn-sm px-12 py-8 radius-8 d-inline-flex align-items-center gap-1">
                <iconify-icon icon="solar:chart-2-outline" class="text-lg"></iconify-icon>
                Sale Amount Report
            </a>
        </div>
    </div>

    {{-- Top KPI Cards --}}
    <div class="row g-3 mb-24">
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-1 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Total Deposited to Admin</p>
                            <h5 class="mb-0 fw-bold text-success-main">৳ {{ number_format($totalApproved, 2) }}</h5>
                        </div>
                        <div class="w-44-px h-44-px bg-success-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:hand-money-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        {{ $depositCount }} approved deposit transactions
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-2 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Pending Approval</p>
                            <h5 class="mb-0 fw-bold text-warning-main">৳ {{ number_format($totalPending, 2) }}</h5>
                        </div>
                        <div class="w-44-px h-44-px bg-warning-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:clock-circle-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Waiting for admin confirmation
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-3 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Today's Deposit</p>
                            <h5 class="mb-0 fw-bold text-info-main">৳ {{ number_format($todayApproved, 2) }}</h5>
                        </div>
                        <div class="w-44-px h-44-px bg-info-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:calendar-date-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <p class="fw-medium text-xs text-primary-light mt-12 mb-0">
                        Deposited today ({{ now()->format('d M Y') }})
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-none border bg-gradient-start-4 h-100">
                <div class="card-body p-20">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Quick Action</p>
                            <h6 class="mb-0 fw-bold text-primary-main">Record Deposit</h6>
                        </div>
                        <div class="w-44-px h-44-px bg-primary-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                            <iconify-icon icon="solar:wallet-money-outline" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <div class="mt-12">
                        <button type="button"
                            class="btn btn-primary btn-sm w-100 radius-8 AjaxModal d-inline-flex align-items-center justify-content-center gap-1"
                            data-ajax-modal="{{ route('sale-deposits.create') }}" data-size="lg"
                            data-onsuccess="SaleDepositIndex.onSaved">
                            <iconify-icon icon="ic:baseline-plus" class="text-lg"></iconify-icon>
                            Deposit Sale Amount
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Main DataTable Card --}}
    <div class="card basic-data-table">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h5 class="card-title mb-0">Deposit Transactions</h5>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div id="tableSearch" class="search-input"></div>
                <button type="button"
                    class="btn btn-primary btn-sm px-12 py-8 radius-8 AjaxModal d-inline-flex align-items-center gap-1"
                    data-ajax-modal="{{ route('sale-deposits.create') }}" data-size="lg"
                    data-onsuccess="SaleDepositIndex.onSaved">
                    <iconify-icon icon="ic:baseline-plus" class="text-lg"></iconify-icon>
                    Deposit Sale Amount
                </button>
            </div>
        </div>

        <div class="card-body">
            <table class="table bordered-table table-scroll mb-0 AjaxDataTable" id="saleDepositsTable" style="width:100%">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Representative</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Trx / Ref ID</th>
                        <th>Date</th>
                        <th>Attachment</th>
                        <th>Note</th>
                        <th>Status</th>
                        <th style="width: 100px;" class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
@endsection

@section('script')
    <script>
        var DATATABLE_URL = "{{ route('sale-deposits.listAjax') }}";

        window.SaleDepositIndex = {
            onSaved: function(res) {
                $('.AjaxDataTable').DataTable().ajax.reload(null, false);
                if (window.Swal) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: res?.msg || 'Saved successfully',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            }
        };

        // Delete handler for pending deposits
        $(document).on('click', '.btn-deposit-delete', function(e) {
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
                        $('.AjaxDataTable').DataTable().ajax.reload(null, false);
                        if (window.Swal) {
                            Swal.fire({
                                icon: 'success',
                                title: res?.msg || 'Deleted',
                                timer: 1200,
                                showConfirmButton: false
                            });
                        }
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON?.msg || 'Delete failed';
                        if (window.Swal) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: msg
                            });
                        } else {
                            alert(msg);
                        }
                    }
                });
            };

            if (window.Swal) {
                Swal.fire({
                    title: 'Delete this deposit?',
                    text: 'This pending deposit record will be removed permanently.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete it'
                }).then((r) => {
                    if (r.isConfirmed) doDelete();
                });
            } else if (confirm('Delete this deposit?')) {
                doDelete();
            }
        });
    </script>
@endsection
