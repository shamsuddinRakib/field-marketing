<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\backend\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'category' => ['nullable', 'string', 'max:50'],
            'priority' => ['nullable', 'string', 'in:all,normal,important,urgent'],
            'unread_only' => ['nullable', 'in:0,1,true,false'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $userId = auth('sanctum')->id() ?: auth()->id();
        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $userId = (int) $userId;
        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);
        $category = trim((string) $request->input('category', ''));
        $priority = trim((string) $request->input('priority', ''));
        $unreadOnly = $request->boolean('unread_only');

        $query = NotificationService::mrQuery($userId);

        if ($category !== '' && $category !== 'all') {
            $query->where('category', $category);
        }

        if ($priority !== '' && $priority !== 'all') {
            $query->where('priority', $priority);
        }

        if ($unreadOnly) {
            $query->whereDoesntHave('reads', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            });
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Notifications fetched successfully.',
            'unread_count' => NotificationService::unreadCountForMr($userId),
            'data' => NotificationResource::collection($paginator->getCollection()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(int $id)
    {
        $userId = auth('sanctum')->id() ?: auth()->id();
        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $userId = (int) $userId;

        $notification = Notification::query()
            ->active()
            ->forMr($userId)
            ->with(['userRead' => function ($q) use ($userId) {
                $q->where('user_id', $userId);
            }])
            ->find($id);

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Notification fetched successfully.',
            'data' => new NotificationResource($notification),
        ]);
    }

    public function markRead(int $id)
    {
        $userId = auth('sanctum')->id() ?: auth()->id();
        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $userId = (int) $userId;

        $notification = Notification::query()
            ->active()
            ->forMr($userId)
            ->find($id);

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        NotificationService::markRead((int) $notification->id, $userId);

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read.',
            'unread_count' => NotificationService::unreadCountForMr($userId),
        ]);
    }

    public function markAllRead()
    {
        $userId = auth('sanctum')->id() ?: auth()->id();
        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $userId = (int) $userId;
        NotificationService::markAllReadForMr($userId);

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read.',
            'unread_count' => 0,
        ]);
    }
}
