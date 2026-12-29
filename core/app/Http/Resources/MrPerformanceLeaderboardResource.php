<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MrPerformanceLeaderboardResource extends JsonResource
{
    /**
     * Transform the MR performance leaderboard payload into an API array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $highlights = $this['highlights'] ?? [];

        return [
            'period_label' => (string) ($this['period_label'] ?? ''),
            'start_date'   => $this['start_date'] ?? null,
            'end_date'     => $this['end_date'] ?? null,
            'filters'      => $this['filters'] ?? [],
            'summary'      => $this['summary'] ?? [],
            'highlights'   => [
                'top_overall_visits_mr' => !empty($highlights['top_overall_visits_mr']) ? new MrPerformanceLeaderboardItemResource($highlights['top_overall_visits_mr']) : null,
                'top_school_college_mr' => !empty($highlights['top_school_college_mr']) ? new MrPerformanceLeaderboardItemResource($highlights['top_school_college_mr']) : null,
                'top_coaching_batch_mr' => !empty($highlights['top_coaching_batch_mr']) ? new MrPerformanceLeaderboardItemResource($highlights['top_coaching_batch_mr']) : null,
                'best_cpv_mr'           => !empty($highlights['best_cpv_mr']) ? new MrPerformanceLeaderboardItemResource($highlights['best_cpv_mr']) : null,
                'best_cptv_mr'          => !empty($highlights['best_cptv_mr']) ? new MrPerformanceLeaderboardItemResource($highlights['best_cptv_mr']) : null,
            ],
            'rows' => MrPerformanceLeaderboardItemResource::collection(collect($this['rows'] ?? [])),
        ];
    }
}
