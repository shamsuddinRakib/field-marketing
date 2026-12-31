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
            'action_url' => self::normalizeActionUrl($data['action_url'] ?? null),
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

    /**
     * Strip internal scheme/host/base-path from action URLs so stored links stay host-independent
     * across localhost, LAN IPs, and production domains while preserving genuine external URLs.
     */
    public static function normalizeActionUrl(?string $actionUrl): ?string
    {
        $raw = trim((string) ($actionUrl ?? ''));
        if ($raw === '') {
            return null;
        }

        if (!str_starts_with($raw, 'http://') && !str_starts_with($raw, 'https://')) {
            return $raw;
        }

        $parts = parse_url($raw);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '' || !self::isInternalHost($host)) {
            return $raw;
        }

        $path = (string) ($parts['path'] ?? '/');
        if ($path === '') {
            $path = '/';
        }

        $baseCandidates = array_unique(array_filter([
            rtrim((string) request()->getBaseUrl(), '/'),
            rtrim((string) parse_url((string) config('app.url'), PHP_URL_PATH), '/'),
        ]));

        foreach ($baseCandidates as $base) {
            if ($path === $base) {
                $path = '/';
                break;
            }
            if (str_starts_with($path, $base . '/')) {
                $path = substr($path, strlen($base)) ?: '/';
                break;
            }
        }

        $normalized = $path;
        if (!empty($parts['query'])) {
            $normalized .= '?' . $parts['query'];
        }
        if (!empty($parts['fragment'])) {
            $normalized .= '#' . $parts['fragment'];
        }

        return $normalized;
    }

    private static function isInternalHost(string $host): bool
    {
        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return true;
        }

        $requestHost = strtolower((string) request()->getHost());
        if ($requestHost !== '' && $host === $requestHost) {
            return true;
        }

        $appHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        if ($appHost !== '' && $host === $appHost) {
            return true;
        }

        // Treat private/reserved IPv4 or IPv6 LAN addresses (e.g. 10.x.x.x, 192.168.x.x) as internal hosts.
        return filter_var($host, FILTER_VALIDATE_IP) !== false
            && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }
}
