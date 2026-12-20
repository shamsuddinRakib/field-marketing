<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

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
            'action_url' => $this->action_url,
            'priority' => $this->priority ?? 'normal',
            'is_active' => (bool) $this->is_active,
            'expires_at' => $this->expires_at ? $this->expires_at->format('Y-m-d H:i:s') : null,
            'is_read' => (bool) $userRead,
            'read_at' => $userRead && $userRead->read_at ? $userRead->read_at->format('Y-m-d H:i:s') : null,
            'created_at' => $this->created_at ? $this->created_at->format('Y-m-d H:i:s') : null,
            'time_ago' => $this->created_at ? $this->created_at->diffForHumans() : null,
        ];
    }
}
