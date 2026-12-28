<?php

namespace App\Http\Resources;

use App\Models\backend\FundRequest;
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

        $isDisbursed = $this->status === 'delivered';
        $isReported = !$isDisbursed && (!is_null($this->received_amount) || !is_null($this->received_at));
        $targetAmount = (float) $this->amount;
        $receivedAmount = ($isDisbursed || $isReported)
            ? (float) ($this->received_amount ?? $this->amount)
            : null;
        $shortAmount = ($receivedAmount !== null)
            ? max(0.0, round($targetAmount - $receivedAmount, 2))
            : 0.0;
        $extraAmount = ($receivedAmount !== null)
            ? max(0.0, round($receivedAmount - $targetAmount, 2))
            : 0.0;

        $receivedNote = $this->fundRequest?->received_note;
        if ($receivedNote === null && !empty($this->note) && str_contains($this->note, 'MR Note:')) {
            $parts = explode('MR Note:', $this->note, 2);
            $receivedNote = isset($parts[1]) ? trim($parts[1]) : null;
        }

        return [
            'id'                          => $this->id,
            'user_id'                     => $this->user_id,
            'fund_request_id'             => $this->fund_request_id,
            'source'                      => $this->fund_request_id ? 'Requisition' : 'Direct Assignment',
            'amount'                      => $targetAmount,
            'received_amount'             => $receivedAmount,
            'short_amount'                => $shortAmount,
            'extra_amount'                => $extraAmount,
            'collection_type'             => $this->collection_type,
            'collection_type_label'       => $this->collection_type ? (FundRequest::COLLECTION_TYPES[$this->collection_type] ?? ucfirst($this->collection_type)) : null,
            'library_id'                  => $this->library_id ? (int) $this->library_id : null,
            'library_name'                => $this->library?->library_name,
            'collection_source'           => $this->collection_source,
            'collection_source_display'   => $this->resolvedSourceDisplay(),
            'note'                        => $this->note,
            'status'                      => $this->status,
            'is_reported'                 => $isReported,
            'awaiting_admin_confirmation' => $isReported,
            'is_disbursed'                => $isDisbursed,
            'can_confirm_receipt'         => $this->status === 'pending' && !$isReported,
            'received_at'                 => $this->received_at ? $this->received_at->format('Y-m-d H:i:s') : null,
            'received_note'               => $receivedNote,
            'created_at'                  => $this->created_at,
            'updated_at'                  => $this->updated_at,
        ];
    }
}
