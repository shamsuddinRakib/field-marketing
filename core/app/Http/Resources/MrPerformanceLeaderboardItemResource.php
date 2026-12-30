<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MrPerformanceLeaderboardItemResource extends JsonResource
{
    /**
     * Transform a single MR performance leaderboard row into an API array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $row = is_array($this->resource) ? $this->resource : (array) $this->resource;

        return [
            'rank'               => (int) ($row['rank'] ?? 0),
            'user_id'            => (int) ($row['user_id'] ?? 0),
            'employee_id'        => $row['employee_id'] ?? null,
            'mr_name'            => (string) ($row['mr_name'] ?? ''),
            'school'             => (int) ($row['school'] ?? 0),
            'college'            => (int) ($row['college'] ?? 0),
            'school_college'     => (int) ($row['school_college'] ?? 0),
            'coaching'           => (int) ($row['coaching'] ?? 0),
            'batch'              => (int) ($row['batch'] ?? 0),
            'coaching_batch'     => (int) ($row['coaching_batch'] ?? 0),
            'selected_visits'    => (int) ($row['selected_visits'] ?? 0),
            'inst_total'         => (int) ($row['inst_total'] ?? 0),
            'unique_institution' => (int) ($row['unique_institution'] ?? 0),
            'unique_teacher'     => (int) ($row['unique_teacher'] ?? 0),
            'raw_teacher'        => (int) ($row['raw_teacher'] ?? 0),
            'total_expense'       => round((float) ($row['total_expense'] ?? 0), 2),
            'cpv'                 => round((float) ($row['cpv'] ?? 0), 2),
            'cptv'                => round((float) ($row['cptv'] ?? 0), 2),
            'active_metric_value' => round((float) ($row['active_metric_value'] ?? 0), 2),
        ];
    }
}
