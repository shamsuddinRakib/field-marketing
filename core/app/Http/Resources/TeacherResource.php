<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeacherResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    // public function toArray(Request $request): array
    // {
    //     return [
    //         'id' => $this->id,
    //         'name' => $this->teacher_name,
    //         'phone' => $this->phone,
    //         'address' => $this->address,
    //         'created_at' => $this->created_at,
    //         'updated_at' => $this->updated_at,
    //     ];
    // }


    public function toArray(Request $request): array
    {
        $institution = $this->institution;
        $rating = $this->getAttribute('rating_summary');

        return [
            'id' => $this->id,
            'name' => $this->teacher_name,
            'phone' => $this->phone,
            'designation' => $this->designation,
            'department' => $this->department,
            'subject' => $this->subject,
            'class_name' => $this->class_name,
            'assign_inst_type' => $this->autoDetectInstType($institution?->institution_name),

            'institution' => $institution ? [
                'id' => $institution->id,
                'name' => $institution->institution_name,
                'code' => $institution->code,
                'assign_inst_type' => $this->autoDetectInstType($institution->institution_name),
            ] : null,

            'upazila_id' => $this->upazila_id ?: $institution?->upazila_id,
            'district_id' => $this->district_id ?: $institution?->district_id,
            'division_id' => $this->division_id ?: $institution?->division_id,

            'upazila' => [
                'id' => $this->upazila_id ?: $institution?->upazila_id,
                'name' => $this->upazila?->upazila_name
                    ?? $institution?->upazila?->upazila_name,
            ],

            'district' => [
                'id' => $this->district_id ?: $institution?->district_id,
                'name' => $this->district?->district_name
                    ?? $institution?->district?->district_name,
            ],

            'division' => [
                'id' => $this->division_id ?: $institution?->division_id,
                'name' => $this->division?->name
                    ?? $this->division?->bn_name
                    ?? $institution?->division?->name
                    ?? $institution?->division?->bn_name,
            ],

            'address' => $this->address ?: $institution?->address,

            'my_rating' => $rating['my_rating'] ?? null,
            'avg_rating' => $rating['avg_rating'] ?? 0.0,
            'rating_count' => $rating['rating_count'] ?? 0,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    private function autoDetectInstType(?string $name): string
    {
        if (!$name) {
            return 'school';
        }

        $lower = mb_strtolower($name);
        if (str_contains($lower, 'college') || str_contains($lower, 'কলেজ')) {
            return 'college';
        }
        if (str_contains($lower, 'school') || str_contains($lower, 'স্কুল') || str_contains($lower, 'বিদ্যালয়') || str_contains($lower, 'মাদ্রাসা') || str_contains($lower, 'madrasah')) {
            return 'school';
        }
        if (str_contains($lower, 'coaching') || str_contains($lower, 'কোচিং')) {
            return 'coaching';
        }
        if (str_contains($lower, 'batch') || str_contains($lower, 'ব্যাচ')) {
            return 'batch';
        }

        return 'school';
    }
}
