<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaderboardReportResource extends JsonResource
{
    /**
     * Transform the leaderboard report payload into an API array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $highlights = $this['highlights'] ?? [];

        return [
            'tab'          => (string) ($this['tab'] ?? 'institutions'),
            'sort_by'      => (string) ($this['sort_by'] ?? 'visits'),
            'period_label' => (string) ($this['period_label'] ?? 'All Time'),
            'start_date'   => $this['start_date'] ?? null,
            'end_date'     => $this['end_date'] ?? null,
            'filters'      => $this['filters'] ?? [],
            'highlights'   => [
                'top_school'  => !empty($highlights['top_school']) ? new LeaderboardItemResource($highlights['top_school']) : null,
                'top_college' => !empty($highlights['top_college']) ? new LeaderboardItemResource($highlights['top_college']) : null,
                'top_library' => !empty($highlights['top_library']) ? new LeaderboardItemResource($highlights['top_library']) : null,
                'top_teacher' => !empty($highlights['top_teacher']) ? new LeaderboardItemResource($highlights['top_teacher']) : null,
            ],
            'rows' => LeaderboardItemResource::collection(collect($this['rows'] ?? [])),
        ];
    }
}
