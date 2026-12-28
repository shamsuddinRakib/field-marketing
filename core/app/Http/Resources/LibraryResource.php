<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LibraryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $rating = $this->getAttribute('rating_summary');

        return [
            'id'            => $this->id,
            'name'          => $this->library_name,
            'owner_name'    => $this->owner_name,
            'lib_type'      => $this->lib_type,
            'phone'         => $this->phone,
            'address'       => $this->address,
            'upazila_id'    => $this->upazila_id,
            'upazila_name'  => $this->upazila?->upazila_name ?? '',
            'district_id'   => $this->district_id,
            'district_name' => $this->district?->district_name ?? '',
            'division_id'   => $this->division_id,
            'division_name' => $this->division?->name ?? ($this->division?->bn_name ?? ''),
            'my_rating'     => $rating['my_rating'] ?? null,
            'avg_rating'    => $rating['avg_rating'] ?? 0.0,
            'rating_count'  => $rating['rating_count'] ?? 0,
        ];
    }
}
