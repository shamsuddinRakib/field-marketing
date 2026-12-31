<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\backend\MarketingRepresentative;
use App\Models\backend\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NotificationController extends Controller
{
    public function index()
    {
        return view('backend.modules.notifications.index');
    }

    public function listAjax(Request $request)
    {
        $draw = (int) $request->input('draw', 0);
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);
        $searchVal = trim((string) $request->input('search.value', ''));

        $audienceFilter = trim((string) $request->input('audience', ''));
        $priorityFilter = trim((string) $request->input('priority', ''));
        $statusFilter = $request->input('is_active', '');

        $base = Notification::query()->with(['targetUser:id,name', 'creator:id,name']);
        $total = (clone $base)->count();

        if ($audienceFilter !== '') {
            $base->where('audience', $audienceFilter);
        }

        if ($priorityFilter !== '') {
            $base->where('priority', $priorityFilter);
        }

        if ($statusFilter !== '' && $statusFilter !== null) {
            $base->where('is_active', (int) $statusFilter);
        }

        if ($searchVal !== '') {
            $base->where(function ($q) use ($searchVal) {
                $q->where('title', 'like', "%{$searchVal}%")
                    ->orWhere('message', 'like', "%{$searchVal}%")
                    ->orWhere('category', 'like', "%{$searchVal}%");
            });
        }

        $filtered = (clone $base)->count();

        $rows = $base->orderByDesc('id')
            ->skip($start)
            ->take($length > 0 ? $length : 10)
            ->get();

        $data = [];
        $serial = $start + 1;

        foreach ($rows as $notification) {
            $titleHtml = '<div><strong>' . e($notification->title) . '</strong></div>'
                . '<div class="text-muted text-xs">' . e(Str::limit($notification->message, 80)) . '</div>';

            $priorityColors = [
                'normal' => 'bg-neutral-200 text-neutral-700',
                'important' => 'bg-warning-focus text-warning-main',
                'urgent' => 'bg-danger-focus text-danger-main',
            ];
            $priorityClass = $priorityColors[$notification->priority] ?? 'bg-neutral-200 text-neutral-700';

            $metaHtml = '<div class="d-flex flex-column gap-1">'
                . '<div class="text-xs"><span class="text-muted fw-medium">Category:</span> '
                . '<span class="badge bg-primary-50 text-primary-600 text-capitalize">' . e(str_replace('_', ' ', $notification->category)) . '</span></div>'
                . '<div class="text-xs"><span class="text-muted fw-medium">Priority:</span> '
                . '<span class="badge ' . $priorityClass . ' text-capitalize">' . e($notification->priority) . '</span></div>'
                . '</div>';

            if ($notification->audience === 'all_mrs') {
                $audienceHtml = '<span class="badge bg-info-focus text-info-main">All MRs</span>';
            } elseif ($notification->audience === 'admins') {
                $audienceHtml = '<span class="badge bg-purple-focus text-purple-main bg-primary-100 text-primary-600">Admins</span>';
            } else {
                $targetName = $notification->targetUser?->name ?: ('User #' . $notification->target_user_id);
                $audienceHtml = '<span class="badge bg-success-focus text-success-main">' . e($targetName) . '</span>';
            }

            $statusBadge = $notification->is_active
                ? '<button type="button" class="btn btn-xs badge bg-success-focus text-success-main border-0 btn-notification-toggle" data-url="' . route('notifications.toggleStatus', $notification->id) . '" title="Click to deactivate">Active</button>'
                : '<button type="button" class="btn btn-xs badge bg-danger-focus text-danger-main border-0 btn-notification-toggle" data-url="' . route('notifications.toggleStatus', $notification->id) . '" title="Click to activate">Inactive</button>';

            $expiresStr = $notification->expires_at
                ? '<div class="text-xs text-muted">Exp: ' . e($notification->expires_at->format('d M Y, h:i A')) . '</div>'
                : '<div class="text-xs text-muted">No expiry</div>';
            $dateHtml = '<div class="text-xs">' . e($notification->created_at?->format('d M Y, h:i A') ?? '-') . '</div>' . $expiresStr;

            $actions = '<div class="d-inline-flex justify-content-end gap-1 w-100">'
                . '<a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-success-focus text-success-main AjaxModal" '
                . 'data-ajax-modal="' . route('notifications.editModal', $notification->id) . '" '
                . 'data-size="lg" '
                . 'data-onsuccess="notificationIndex.onSaved" '
                . 'title="Edit"><iconify-icon icon="lucide:edit"></iconify-icon></a>'
                . '<a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-danger-focus text-danger-main btn-notification-delete" '
                . 'data-url="' . route('notifications.destroy', $notification->id) . '" '
                . 'title="Delete"><iconify-icon icon="mdi:delete"></iconify-icon></a>'
                . '</div>';

            $data[] = [
                $serial++,
                $titleHtml,
                $metaHtml,
                $audienceHtml,
                $statusBadge,
                $dateHtml,
                $actions,
            ];
        }

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $data,
        ]);
    }

    public function createModal()
    {
        return view('backend.modules.notifications.create_modal');
    }

    public function store(Request $request)
    {
        $validated = $this->validateNotification($request);

        NotificationService::send([
            'title' => $validated['title'],
            'message' => $validated['message'],
            'category' => $validated['category'],
            'audience' => $validated['audience'],
            'target_user_id' => $validated['audience'] === 'specific_user' ? ($validated['target_user_id'] ?? null) : null,
            'action_url' => NotificationService::normalizeActionUrl($validated['action_url'] ?? null),
            'priority' => $validated['priority'],
            'is_active' => $request->boolean('is_active', false),
            'expires_at' => $validated['expires_at'] ?? null,
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'status' => true,
            'msg' => 'Notification created successfully.',
        ]);
    }

    public function editModal(Notification $notification)
    {
        $notification->load('targetUser:id,name');
        return view('backend.modules.notifications.edit_modal', compact('notification'));
    }

    public function update(Request $request, Notification $notification)
    {
        $validated = $this->validateNotification($request);

        $notification->update([
            'title' => $validated['title'],
            'message' => $validated['message'],
            'category' => $validated['category'],
            'audience' => $validated['audience'],
            'target_user_id' => $validated['audience'] === 'specific_user' ? ($validated['target_user_id'] ?? null) : null,
            'action_url' => NotificationService::normalizeActionUrl($validated['action_url'] ?? null),
            'priority' => $validated['priority'],
            'is_active' => $request->boolean('is_active', false),
            'expires_at' => $validated['expires_at'] ?? null,
        ]);

        return response()->json([
            'status' => true,
            'msg' => 'Notification updated successfully.',
        ]);
    }

    public function toggleStatus(Notification $notification)
    {
        $notification->is_active = !$notification->is_active;
        $notification->save();

        return response()->json([
            'status' => true,
            'is_active' => (bool) $notification->is_active,
            'msg' => $notification->is_active ? 'Notification activated.' : 'Notification deactivated.',
        ]);
    }

    public function destroy(Notification $notification)
    {
        $notification->reads()->forceDelete();
        $notification->delete();

        return response()->json([
            'status' => true,
            'msg' => 'Notification deleted successfully.',
        ]);
    }

    public function representativesSelect2(Request $request)
    {
        $term = trim((string) $request->input('q', ''));

        $representatives = MarketingRepresentative::with('user:id,name')
            ->where('status', 1)
            ->whereNotNull('user_id')
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($builder) use ($term) {
                    $builder->where('employee_id', 'like', "%{$term}%")
                        ->orWhereHas('user', fn($q) => $q->where('name', 'like', "%{$term}%"));
                });
            })
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        return response()->json([
            'results' => $representatives->map(function ($rep) {
                $name = $rep->user?->name ?: ('MR #' . $rep->id);
                $code = $rep->employee_id ? ' (' . $rep->employee_id . ')' : '';

                return [
                    'id' => (int) $rep->user_id,
                    'text' => trim($name . $code),
                ];
            })->values(),
        ]);
    }

    public function bellFeed()
    {
        $userId = (int) auth()->id();
        $items = NotificationService::adminQuery($userId)->limit(10)->get();
        $unreadCount = NotificationService::unreadCountForAdmin($userId);

        return response()->json([
            'status' => true,
            'unread_count' => $unreadCount,
            'notifications' => NotificationResource::collection($items),
        ]);
    }

    public function markRead(Notification $notification)
    {
        $userId = (int) auth()->id();
        NotificationService::markRead((int) $notification->id, $userId);

        return response()->json([
            'status' => true,
            'unread_count' => NotificationService::unreadCountForAdmin($userId),
        ]);
    }

    public function markAllRead()
    {
        $userId = (int) auth()->id();
        NotificationService::markAllReadForAdmins($userId);

        return response()->json([
            'status' => true,
            'unread_count' => 0,
            'msg' => 'All notifications marked as read.',
        ]);
    }

    private function validateNotification(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'message' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'string', 'max:50'],
            'audience' => ['required', 'in:all_mrs,specific_user,admins'],
            'target_user_id' => ['required_if:audience,specific_user', 'nullable', 'integer', 'exists:users,id'],
            'action_url' => ['nullable', 'string', 'max:255'],
            'priority' => ['required', 'in:normal,important,urgent'],
            'expires_at' => ['nullable', 'date'],
        ]);
    }
}
