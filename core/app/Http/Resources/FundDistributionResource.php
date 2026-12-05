<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FundDistributionResource extends JsonResource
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
            'id'                  => $this->id,
            'user_id'             => $this->user_id,
            'fund_request_id'     => $this->fund_request_id,
            'source'              => $this->fund_request_id ? 'Requisition' : 'Direct Assignment',
            'amount'              => (float) $this->amount,
            'note'                => $this->note,
            'status'              => $this->status,
            'created_at'          => $this->created_at,
            'updated_at'          => $this->updated_at,
        ];
    }
}
