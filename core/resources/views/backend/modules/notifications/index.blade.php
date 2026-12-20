@extends('backend.layouts.master')

@section('meta')
    <title>Notifications</title>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Notifications</h6>
            <p class="text-muted m-0">Manage announcements, maintenance notices, and system alerts</p>
        </div>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="{{ route('backend.dashboard') }}" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon> Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">Notifications</li>
        </ul>
    </div>

    <div class="card basic-data-table">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <select id="filterAudience" class="form-select form-select-sm" style="width: 150px;">
                    <option value="">All Audiences</option>
                    <option value="all_mrs">All MRs</option>
                    <option value="specific_user">Specific MR</option>
                    <option value="admins">Admins</option>
                </select>
                <select id="filterPriority" class="form-select form-select-sm" style="width: 140px;">
                    <option value="">All Priorities</option>
                    <option value="normal">Normal</option>
                    <option value="important">Important</option>
                    <option value="urgent">Urgent</option>
                </select>
                <select id="filterStatus" class="form-select form-select-sm" style="width: 130px;">
                    <option value="">All Status</option>
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                </select>
            </div>

            <div class="actions-bar d-flex align-items-center gap-2 flex-wrap">
                <div class="search-set me-2">
                    <div id="tableSearch" class="search-input"></div>
                </div>

                <ul class="table-top-head list-unstyled d-flex align-items-center gap-2 mb-0">
                    @include('backend.include.buttons')
                </ul>

                <button class="d-flex btn btn-primary btn-sm px-12 py-8 radius-8 AjaxModal"
                    data-ajax-modal="{{ route('notifications.createModal') }}" data-size="lg"
                    data-onsuccess="notificationIndex.onSaved">
                    <iconify-icon icon="ic:baseline-plus" class="text-xl"></iconify-icon> Add Notification
                </button>
            </div>
        </div>

        <div class="card-body">
            <table class="table bordered-table table-scroll mb-0 AjaxDataTable" style="width:100%">
                <thead>
                    <tr>
                        <th style="width:55px">S.L</th>
                        <th>Title & Message</th>
                        <th style="width:130px">Category / Priority</th>
                        <th style="width:140px">Audience</th>
                        <th style="width:90px">Status</th>
                        <th style="width:165px">Created / Expires</th>
                        <th style="width:100px" class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
@endsection

@section('script')
    <script>
        var DATATABLE_URL = "{{ route('notifications.list.ajax') }}";

        window.notificationIndex = {
            onSaved: function(res) {
                $('.AjaxDataTable').DataTable().ajax.reload(null, false);
                if (typeof window.refreshAdminNotifications === 'function') {
                    window.refreshAdminNotifications();
                }
                if (window.Swal) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Saved',
                        text: res?.msg || 'Notification saved successfully!',
                        timer: 1200,
                        showConfirmButton: false
                    });
                }
            }
        };

        $(document).ready(function() {
            $('.AjaxDataTable').on('preXhr.dt', function(e, settings, data) {
                data.audience = $('#filterAudience').val();
                data.priority = $('#filterPriority').val();
                data.is_active = $('#filterStatus').val();
            });

            $('#filterAudience, #filterPriority, #filterStatus').on('change', function() {
                $('.AjaxDataTable').DataTable().ajax.reload();
            });
        });

        $(document).on('click', '.btn-notification-toggle', function(e) {
            e.preventDefault();
            const url = $(this).data('url');
            $.ajax({
                url: url,
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(res) {
                    $('.AjaxDataTable').DataTable().ajax.reload(null, false);
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Updated',
                            text: res?.msg || 'Status updated.',
                            timer: 1000,
                            showConfirmButton: false
                        });
                    }
                }
            });
        });

        $(document).on('click', '.btn-notification-delete', function(e) {
            e.preventDefault();
            const url = $(this).data('url');

            Swal.fire({
                title: 'Are you sure?',
                text: 'This notification will be permanently deleted.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (!result.isConfirmed) return;

                $.ajax({
                    url: url,
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(res) {
                        $('.AjaxDataTable').DataTable().ajax.reload(null, false);
                        if (typeof window.refreshAdminNotifications === 'function') {
                            window.refreshAdminNotifications();
                        }
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted',
                            text: res?.msg || 'Notification deleted.',
                            timer: 1000,
                            showConfirmButton: false
                        });
                    }
                });
            });
        });
    </script>
@endsection
