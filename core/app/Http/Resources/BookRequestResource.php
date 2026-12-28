<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookRequestResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // return parent::toArray($request);

        return [
            'id' => $this->id,
            'request_group_id' => $this->request_group_id,
            'request_type' => $this->request_type ?? 'specimen',
            'request_type_label' => $this->requestTypeLabel(),
            'phone' => $this->phone,
            'courier_service' => $this->courier_service,
            'upazila_id' => $this->upazila_id ? (int) $this->upazila_id : null,
            'upazila' => $this->whenLoaded('upazila', fn() => $this->upazila ? [
                'id' => (int) $this->upazila->id,
                'name' => $this->upazila->upazila_name,
            ] : null),
            'district_id' => $this->district_id ? (int) $this->district_id : null,
            'district' => $this->whenLoaded('district', fn() => $this->district ? [
                'id' => (int) $this->district->district_id,
                'name' => $this->district->district_name,
            ] : null),
            'division_id' => $this->division_id ? (int) $this->division_id : null,
            'division' => $this->whenLoaded('division', fn() => $this->division ? [
                'id' => (int) $this->division->id,
                'name' => $this->division->name ?? $this->division->bn_name,
            ] : null),
            'note' => $this->note,
            'request_date' => $this->request_date,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'received_at' => $this->received_at ? $this->received_at->format('Y-m-d H:i:s') : null,
            'received_note' => $this->received_note,
            'can_confirm_receipt' => $this->status === 'approved' && is_null($this->received_at),
            'items' => $this->whenLoaded('items', function () {
                return $this->items->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'product_id' => $item->product_id,
                        'quantity' => $item->quantity,
                        'product' => $item->relationLoaded('product') && $item->product ? [
                            'id' => $item->product->id,
                            'name' => $item->product->name,
                            'slug' => $item->product->slug,
                            'sku' => $item->product->sku,
                            'brand_id' => $item->product->brand_id,
                        ] : null,
                    ];
                });
            }),
        ];
    }
}
