<div class="modal-header py-16 px-24 border-0">
    <h5 class="modal-title fw-semibold">Edit Notification</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<form action="{{ route('notifications.update', $notification->id) }}" method="POST" data-ajax="true">
    @csrf
    @method('PUT')
    <div class="modal-body p-24">
        <div class="row g-3">
            <div class="col-md-12">
                <label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control" value="{{ $notification->title }}" required maxlength="191">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                <select name="category" class="form-select" required>
                    @foreach (['announcement' => 'Announcement', 'maintenance' => 'Maintenance', 'holiday' => 'Holiday', 'system' => 'System Alert', 'book_request' => 'Book Request', 'fund_request' => 'Fund Request', 'sale_deposit' => 'Sale Deposit', 'book_return' => 'Book Return'] as $val => $label)
                        <option value="{{ $val }}" @selected($notification->category === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Priority <span class="text-danger">*</span></label>
                <select name="priority" class="form-select" required>
                    <option value="normal" @selected($notification->priority === 'normal')>Normal</option>
                    <option value="important" @selected($notification->priority === 'important')>Important</option>
                    <option value="urgent" @selected($notification->priority === 'urgent')>Urgent</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Audience <span class="text-danger">*</span></label>
                <select name="audience" id="notifEditAudience" class="form-select" required>
                    <option value="all_mrs" @selected($notification->audience === 'all_mrs')>All MRs</option>
                    <option value="specific_user" @selected($notification->audience === 'specific_user')>Specific MR</option>
                    <option value="admins" @selected($notification->audience === 'admins')>Admins</option>
                </select>
            </div>

            <div class="col-md-12 {{ $notification->audience === 'specific_user' ? '' : 'd-none' }}" id="notifEditTargetWrap">
                <label class="form-label fw-semibold">Select MR <span class="text-danger">*</span></label>
                <select name="target_user_id" id="notifEditTargetUser" class="form-select" style="width: 100%;">
                    @if ($notification->targetUser)
                        <option value="{{ $notification->targetUser->id }}" selected>{{ $notification->targetUser->name }}</option>
                    @endif
                </select>
            </div>

            <div class="col-md-12">
                <label class="form-label fw-semibold">Message <span class="text-danger">*</span></label>
                <textarea name="message" rows="4" class="form-control" required>{{ $notification->message }}</textarea>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Expires At (Optional)</label>
                <input type="datetime-local" name="expires_at" class="form-control"
                    value="{{ $notification->expires_at ? $notification->expires_at->format('Y-m-d\TH:i') : '' }}">
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Action URL (Optional)</label>
                <input type="text" name="action_url" class="form-control" value="{{ $notification->action_url }}" maxlength="255">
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
                        <label class="form-label fw-semibold mb-0" for="notifEditActive">Notification Status</label>
                        <div class="text-xs text-muted">Active notifications are visible to the selected audience.</div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span id="notifEditStatusBadge"
                            class="badge {{ $notification->is_active ? 'bg-success-focus text-success-main' : 'bg-danger-focus text-danger-main' }}">
                            {{ $notification->is_active ? 'Active' : 'Inactive' }}
                        </span>
                        <label class="notif-switch" for="notifEditActive">
                            <input type="checkbox" name="is_active" value="1" id="notifEditActive" @checked($notification->is_active)>
                            <span class="notif-switch-slider"></span>
                        </label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal-footer border-0 px-24 pb-24">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary btn-sm">Update Notification</button>
    </div>
</form>

<script>
    (function() {
        const $audience = $('#notifEditAudience');
        const $wrap = $('#notifEditTargetWrap');
        const $select = $('#notifEditTargetUser');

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
                $select.prop('required', false);
            }
        }

        $audience.on('change', toggleTarget);
        toggleTarget();

        $('#notifEditActive').on('change', function() {
            const $badge = $('#notifEditStatusBadge');
            if ($(this).is(':checked')) {
                $badge.removeClass('bg-danger-focus text-danger-main').addClass('bg-success-focus text-success-main').text('Active');
            } else {
                $badge.removeClass('bg-success-focus text-success-main').addClass('bg-danger-focus text-danger-main').text('Inactive');
            }
        });
    })();
</script>
