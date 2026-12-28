<?php

namespace App\Services;

use App\Models\backend\Notification;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    public static function send(array $data): Notification
    {
        return Notification::create([
            'title' => $data['title'],
            'message' => $data['message'],
            'category' => $data['category'] ?? 'announcement',
            'audience' => $data['audience'] ?? 'all_mrs',
            'target_user_id' => $data['target_user_id'] ?? null,
            'reference_id' => $data['reference_id'] ?? null,
            'action_url' => $data['action_url'] ?? null,
            'priority' => $data['priority'] ?? 'normal',
            'is_active' => isset($data['is_active']) ? (bool) $data['is_active'] : true,
            'expires_at' => $data['expires_at'] ?? null,
            'created_by' => $data['created_by'] ?? auth()->id(),
        ]);
    }

    public static function sendSafe(array $data): void
    {
        try {
            self::send($data);
        } catch (\Throwable $e) {
            // Keep core business flows uninterrupted if notification write fails.
        }
    }

    public static function notifyAdmins(
        string $title,
        string $message,
        string $category,
        ?int $referenceId = null,
        ?string $actionUrl = null,
        string $priority = 'normal',
        ?int $createdBy = null
    ): void {
        self::sendSafe([
            'title' => $title,
            'message' => $message,
            'category' => $category,
            'audience' => 'admins',
            'target_user_id' => null,
            'reference_id' => $referenceId,
            'action_url' => $actionUrl,
            'priority' => $priority,
            'created_by' => $createdBy ?? auth()->id(),
        ]);
    }

    public static function notifyMr(
        int $userId,
        string $title,
        string $message,
        string $category,
        ?int $referenceId = null,
        ?string $actionUrl = null,
        string $priority = 'normal',
        ?int $createdBy = null
    ): void {
        self::sendSafe([
            'title' => $title,
            'message' => $message,
            'category' => $category,
            'audience' => 'specific_user',
            'target_user_id' => $userId,
            'reference_id' => $referenceId,
            'action_url' => $actionUrl,
            'priority' => $priority,
            'created_by' => $createdBy ?? auth()->id(),
        ]);
    }

    public static function mrQuery(int $userId)
    {
        return Notification::query()
            ->active()
            ->forMr($userId)
            ->with(['userRead' => function ($q) use ($userId) {
                $q->where('user_id', $userId);
            }])
            ->orderByDesc('id');
    }

    public static function adminQuery(int $userId)
    {
        return Notification::query()
            ->active()
            ->forAdmins()
            ->with(['userRead' => function ($q) use ($userId) {
                $q->where('user_id', $userId);
            }])
            ->orderByDesc('id');
    }

    public static function unreadCountForMr(int $userId): int
    {
        return (int) Notification::query()
            ->active()
            ->forMr($userId)
            ->whereDoesntHave('reads', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })
            ->count();
    }

    public static function unreadCountForAdmin(int $userId): int
    {
        return (int) Notification::query()
            ->active()
            ->forAdmins()
            ->whereDoesntHave('reads', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })
            ->count();
    }

    public static function markRead(int $notificationId, int $userId): bool
    {
        $now = now();

        DB::table('notification_reads')->updateOrInsert(
            [
                'notification_id' => $notificationId,
                'user_id' => $userId,
            ],
            [
                'read_at' => $now,
                'deleted_at' => null,
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        return true;
    }

    public static function markAllReadForMr(int $userId): int
    {
        $ids = Notification::query()
            ->active()
            ->forMr($userId)
            ->whereDoesntHave('reads', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })
            ->pluck('id');

        foreach ($ids as $id) {
            self::markRead((int) $id, $userId);
        }

        return $ids->count();
    }

    public static function markAllReadForAdmins(int $userId): int
    {
        $ids = Notification::query()
            ->active()
            ->forAdmins()
            ->whereDoesntHave('reads', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })
            ->pluck('id');

        foreach ($ids as $id) {
            self::markRead((int) $id, $userId);
        }

        return $ids->count();
    }
}
