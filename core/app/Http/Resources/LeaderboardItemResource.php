<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaderboardItemResource extends JsonResource
{
    /**
     * Transform a single leaderboard entry into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $row = is_array($this->resource) ? $this->resource : (array) $this->resource;

        return [
            'rank'             => (int) ($row['rank'] ?? 0),
            'id'               => (int) ($row['id'] ?? 0),
            'name'             => (string) ($row['name'] ?? ''),
            'sub_type'         => $this->when(array_key_exists('sub_type', $row), fn() => $row['sub_type']),
            'institution_name' => $this->when(array_key_exists('institution_name', $row), fn() => $row['institution_name']),
            'phone'            => $this->when(array_key_exists('phone', $row), fn() => $row['phone']),
            'location'         => (string) ($row['location'] ?? '-'),
            'total_visits'     => (int) ($row['total_visits'] ?? 0),
            'unique_teachers'  => $this->when(array_key_exists('unique_teachers', $row), fn() => (int) ($row['unique_teachers'] ?? 0)),
            'specimen_qty'     => (int) ($row['specimen_qty'] ?? 0),
            'spot_sale_total'  => round((float) ($row['spot_sale_total'] ?? 0), 2),
            'last_visit_date'  => (string) ($row['last_visit_date'] ?? '-'),
        ];
    }
}
