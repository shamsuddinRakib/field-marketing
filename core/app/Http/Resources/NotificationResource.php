<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Route;

class NotificationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $userRead = $this->relationLoaded('userRead') ? $this->userRead : null;

        return [
            'id' => (int) $this->id,
            'title' => $this->title,
            'message' => $this->message,
            'category' => $this->category ?? 'announcement',
            'audience' => $this->audience ?? 'all_mrs',
            'target_user_id' => $this->target_user_id ? (int) $this->target_user_id : null,
            'reference_id' => $this->reference_id ? (int) $this->reference_id : null,
            'action_url' => $this->resolveActionUrl(),
            'priority' => $this->priority ?? 'normal',
            'is_active' => (bool) $this->is_active,
            'expires_at' => $this->expires_at ? $this->expires_at->format('Y-m-d H:i:s') : null,
            'is_read' => (bool) $userRead,
            'read_at' => $userRead && $userRead->read_at ? $userRead->read_at->format('Y-m-d H:i:s') : null,
            'created_at' => $this->created_at ? $this->created_at->format('Y-m-d H:i:s') : null,
            'time_ago' => $this->created_at ? $this->created_at->diffForHumans() : null,
        ];
    }

    /**
     * Resolve legacy /admin/... or empty action_url values to valid application URLs.
     */
    private function resolveActionUrl(): ?string
    {
        $raw = trim((string) ($this->action_url ?? ''));

        if ($raw !== '') {
            $raw = \App\Services\NotificationService::normalizeActionUrl($raw) ?? $raw;

            if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
                return $raw;
            }

            $legacyMap = [
                '/admin/fund-request/fund-requests' => 'fund-request.index',
                '/admin/book-request/book-requests' => 'book-request.book-requests.index',
                '/admin/book-return/book-returns'   => 'book-return.book-returns.index',
                '/admin/sale-deposits'              => 'sale-deposits.index',
            ];

            if (isset($legacyMap[$raw]) && Route::has($legacyMap[$raw])) {
                return route($legacyMap[$raw]);
            }

            $cleaned = str_starts_with($raw, '/admin/')
                ? substr($raw, 6)
                : $raw;

            return url($cleaned);
        }

        if (($this->audience ?? '') === 'admins') {
            $categoryRoutes = [
                'fund_request' => 'fund-request.index',
                'book_request' => 'book-request.book-requests.index',
                'book_return'  => 'book-return.book-returns.index',
                'sale_deposit' => 'sale-deposits.index',
                'expense'      => 'expense.index',
            ];

            $routeName = $categoryRoutes[$this->category ?? ''] ?? 'notifications.index';
            return Route::has($routeName) ? route($routeName) : null;
        }

        return null;
    }
}
