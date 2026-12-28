<?php

namespace App\Http\Resources;

use App\Models\backend\FundRequest;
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
        $isDisbursed = $this->status === 'received' || $distribution?->status === 'delivered';
        $isReported = $this->status !== 'received'
            && $distribution?->status !== 'delivered'
            && (
                !is_null($this->received_amount)
                || !is_null($this->received_at)
                || !is_null($distribution?->received_amount)
                || !is_null($distribution?->received_at)
            );
        $requestedAmount = (float) $this->amount;
        $receivedAmount = ($isDisbursed || $isReported)
            ? (float) ($this->received_amount ?? $distribution?->received_amount ?? $this->amount)
            : null;
        $shortAmount = ($receivedAmount !== null)
            ? max(0.0, round($requestedAmount - $receivedAmount, 2))
            : 0.0;
        $extraAmount = ($receivedAmount !== null)
            ? max(0.0, round($receivedAmount - $requestedAmount, 2))
            : 0.0;

        $collectionType = $this->collection_type ?? $distribution?->collection_type;
        $libraryId = $this->library_id ?? $distribution?->library_id;
        $libraryName = $this->library?->library_name ?? $distribution?->library?->library_name;
        $collectionSource = $this->collection_source ?? $distribution?->collection_source;
        $sourceDisplay = $this->resolvedSourceDisplay() ?? $distribution?->resolvedSourceDisplay();

        return [
            'id'                          => $this->id,
            'user_id'                     => $this->user_id,
            'phone'                       => $this->phone,
            'upazila_id'                  => $this->upazila_id ? (int) $this->upazila_id : null,
            'upazila_name'                => $this->upazila?->upazila_name,
            'district_id'                 => $this->district_id ? (int) $this->district_id : null,
            'district_name'               => $this->district?->district_name,
            'division_id'                 => $this->division_id ? (int) $this->division_id : null,
            'division_name'               => $this->division?->name ?? $this->division?->bn_name,
            'amount'                      => $requestedAmount,
            'received_amount'             => $receivedAmount,
            'short_amount'                => $shortAmount,
            'extra_amount'                => $extraAmount,
            'collection_type'             => $collectionType,
            'collection_type_label'       => $collectionType ? (FundRequest::COLLECTION_TYPES[$collectionType] ?? ucfirst($collectionType)) : null,
            'library_id'                  => $libraryId ? (int) $libraryId : null,
            'library_name'                => $libraryName,
            'collection_source'           => $collectionSource,
            'collection_source_display'   => $sourceDisplay,
            'note'                        => $this->note,
            'status'                      => $this->status,
            'distribution_status'         => $distribution?->status,
            'is_reported'                 => $isReported,
            'awaiting_admin_confirmation' => $isReported,
            'is_disbursed'                => $isDisbursed,
            'received_at'                 => $this->received_at ? $this->received_at->format('Y-m-d H:i:s') : null,
            'received_note'               => $this->received_note,
            'can_confirm_receipt'         => $this->status === 'approved' && is_null($this->received_at),
            'created_at'                  => $this->created_at,
            'updated_at'                  => $this->updated_at,
        ];
    }
}
