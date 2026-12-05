<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MrLocationResource extends JsonResource
{
    /**
     * Transform an MR location record into an API array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $latitudes  = is_array($this->latitude) ? $this->latitude : [$this->latitude];
        $longitudes = is_array($this->longitude) ? $this->longitude : [$this->longitude];

        $locations = [];
        foreach ($latitudes as $index => $latitude) {
            if (isset($longitudes[$index])) {
                $locations[] = [
                    'latitude'  => (string) $latitude,
                    'longitude' => (string) $longitudes[$index],
                ];
            }
        }

        return [
            'id'         => $this->id,
            'user_id'    => $this->user_id,
            'date'       => $this->getRawOriginal('date') ?? ($this->date ? $this->date->format('Y-m-d') : null),
            'distance'   => (int) ($this->distance ?: mr_location_distance()),
            'location'   => $locations,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
