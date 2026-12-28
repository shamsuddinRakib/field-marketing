<div class="modal-header py-16 px-24 border-0">
    <h5 class="modal-title fw-semibold">Add Notification</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<form action="{{ route('notifications.store') }}" method="POST" data-ajax="true">
    @csrf
    <div class="modal-body p-24">
        <div class="row g-3">
            <div class="col-md-12">
                <label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control" placeholder="e.g. App Maintenance Notice" required maxlength="191">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                <select name="category" class="form-select" required>
                    <option value="announcement">Announcement</option>
                    <option value="maintenance">Maintenance</option>
                    <option value="holiday">Holiday</option>
                    <option value="system">System Alert</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Priority <span class="text-danger">*</span></label>
                <select name="priority" class="form-select" required>
                    <option value="normal">Normal</option>
                    <option value="important">Important</option>
                    <option value="urgent">Urgent</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Audience <span class="text-danger">*</span></label>
                <select name="audience" id="notifCreateAudience" class="form-select" required>
                    <option value="all_mrs">All MRs</option>
                    <option value="specific_user">Specific MR</option>
                    <option value="admins">Admins</option>
                </select>
            </div>

            <div class="col-md-12 d-none" id="notifCreateTargetWrap">
                <label class="form-label fw-semibold">Select MR <span class="text-danger">*</span></label>
                <select name="target_user_id" id="notifCreateTargetUser" class="form-select" style="width: 100%;"></select>
            </div>

            <div class="col-md-12">
                <label class="form-label fw-semibold">Message <span class="text-danger">*</span></label>
                <textarea name="message" rows="4" class="form-control" placeholder="Write notification message..." required></textarea>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Expires At (Optional)</label>
                <input type="datetime-local" name="expires_at" class="form-control">
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Action URL (Optional)</label>
                <input type="text" name="action_url" class="form-control" placeholder="e.g. /admin/book-request/book-requests" maxlength="255">
            </div>

            <div class="col-md-12">
                <style>
                    .notif-switch { position: relative; display: inline-block; width: 46px; height: 24px; margin: 0; cursor: pointer; flex-shrink: 0; }
                    .notif-switch input { opacity: 0; width: 0; height: 0; position: absolute; }
                    .notif-switch-slider { position: absolute; inset: 0; background-color: #cbd5e1; border-radius: 999px; transition: background-color .2s ease; }
                    .notif-switch-slider::before { content: ""; position: absolute; width: 18px; height: 18px; left: 3px; top: 3px; background-color: #ffffff; border-radius: 50%; box-shadow: 0 1px 3px rgba(0,0,0,.25); transition: transform .2s ease; }
                    .notif-switch input:checked + .notif-switch-slider { background-color: #2563eb; }
                    .notif-switch input:checked + .notif-switch-slider::before { transform: translateX(22px); }
                </style>
                <div class="d-flex align-items-center justify-content-between px-16 py-12 radius-8 border bg-neutral-50">
                    <div>
                        <label class="form-label fw-semibold mb-0" for="notifCreateActive">Notification Status</label>
                        <div class="text-xs text-muted">Toggle on to publish immediately, or off to save as inactive.</div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span id="notifCreateStatusBadge" class="badge bg-success-focus text-success-main">Active</span>
                        <label class="notif-switch" for="notifCreateActive">
                            <input type="checkbox" name="is_active" value="1" id="notifCreateActive" checked>
                            <span class="notif-switch-slider"></span>
                        </label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal-footer border-0 px-24 pb-24">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary btn-sm">Create Notification</button>
    </div>
</form>

<script>
    (function() {
        const $audience = $('#notifCreateAudience');
        const $wrap = $('#notifCreateTargetWrap');
        const $select = $('#notifCreateTargetUser');

        $select.select2({
            dropdownParent: $select.closest('.modal'),
            placeholder: 'Search MR by name or employee ID...',
            allowClear: true,
            ajax: {
                url: "{{ route('notifications.representatives.select2') }}",
                dataType: 'json',
                delay: 250,
                data: function(params) {
                    return { q: params.term || '' };
                },
                processResults: function(data) {
                    return { results: data.results || [] };
                }
            }
        });

        function toggleTarget() {
            if ($audience.val() === 'specific_user') {
                $wrap.removeClass('d-none');
                $select.prop('required', true);
            } else {
                $wrap.addClass('d-none');
                $select.prop('required', false).val(null).trigger('change');
            }
        }

        $audience.on('change', toggleTarget);
        toggleTarget();

        $('#notifCreateActive').on('change', function() {
            const $badge = $('#notifCreateStatusBadge');
            if ($(this).is(':checked')) {
                $badge.removeClass('bg-danger-focus text-danger-main').addClass('bg-success-focus text-success-main').text('Active');
            } else {
                $badge.removeClass('bg-success-focus text-success-main').addClass('bg-danger-focus text-danger-main').text('Inactive');
            }
        });
    })();
</script>
