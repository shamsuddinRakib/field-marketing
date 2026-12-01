<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FundRequestResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // return parent::toArray($request);

        $distribution = $this->fundDistribution;

        return [
            'id'                  => $this->id,
            'user_id'             => $this->user_id,
            'amount'              => (float) $this->amount,
            'note'                => $this->note,
            'status'              => $this->status,
            'distribution_status' => $distribution?->status,
            'is_disbursed'        => $this->status === 'received' || $distribution?->status === 'delivered',
            'received_at'         => $this->received_at ? $this->received_at->format('Y-m-d H:i:s') : null,
            'received_note'       => $this->received_note,
            'can_confirm_receipt' => ($this->status === 'approved' || $distribution?->status === 'pending') && is_null($this->received_at),
            'created_at'          => $this->created_at,
            'updated_at'          => $this->updated_at,
        ];
    }
}
