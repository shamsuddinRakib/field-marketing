@extends('backend.layouts.master')

@section('meta')
    <title>Student Gifts</title>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Student Gift List</h6>
            <p class="m-0">Books gifted to financially weak students (deducted from Specimen Stock)</p>
        </div>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="{{ route('backend.dashboard') }}" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon> Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">Student Gifts</li>
        </ul>
    </div>

    <div class="card basic-data-table">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="card-title mb-0">Student Gifts</h5>
            <div class="actions-bar d-flex align-items-center gap-2 flex-wrap">
                <div class="search-set me-2">
                    <div id="tableSearch" class="search-input"></div>
                </div>

                <ul class="table-top-head list-unstyled d-flex align-items-center gap-2 mb-0">
                    @include('backend.include.buttons')
                </ul>

                <a href="{{ route('spot-sales.index') }}"
                    class="d-flex align-items-center gap-1 btn btn-outline-secondary btn-sm px-12 py-8 radius-8">
                    <iconify-icon icon="solar:cart-check-outline" class="text-lg"></iconify-icon>Spot Sales
                </a>
                <a href="{{ route('student-gifts.create') }}"
                    class="d-flex align-items-center gap-1 btn btn-primary btn-sm px-12 py-8 radius-8">
                    <iconify-icon icon="ic:baseline-plus" class="text-xl"></iconify-icon>Add Student Gift
                </a>
            </div>
        </div>

        <div class="card-body">
            <table class="table bordered-table table-scroll mb-0 AjaxDataTable" id="studentGiftsTable" style="width:100%">
                <thead>
                    <tr>
                        <th style="width:60px">
                            <div class="form-check style-check d-flex align-items-center">
                                <input class="form-check-input" type="checkbox" id="select-all">
                                <label class="form-check-label">S.L</label>
                            </div>
                        </th>
                        <th>Representative</th>
                        <th>Student</th>
                        <th>Class &amp; Institution</th>
                        <th>Qty</th>
                        <th>Stock Type</th>
                        <th>Note</th>
                        <th>Date</th>
                        <th style="width:90px">Action</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
@endsection

@section('script')
    <script>
        var DATATABLE_URL = "{{ route('student-gifts.list.ajax') }}";
    </script>
@endsection
