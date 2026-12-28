<?php

namespace App\Models\backend;

use Illuminate\Database\Eloquent\Model;

class FundDistribution extends Model
{
    protected $table = 'fund_distributions';
    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    public const COLLECTION_TYPES = FundRequest::COLLECTION_TYPES;

    protected $attributes = [
        'status' => 'pending',
    ];

    protected $casts = [
        'amount'          => 'decimal:2',
        'received_amount' => 'decimal:2',
        'received_at'     => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function library()
    {
        return $this->belongsTo(Library::class, 'library_id');
    }

    public function fundRequest()
    {
        return $this->belongsTo(FundRequest::class, 'fund_request_id');
    }

    public function isReportedByMr(): bool
    {
        if ($this->status === 'delivered') {
            return false;
        }

        return !is_null($this->received_amount) || !is_null($this->received_at);
    }

    public function effectiveReceivedAmount(): float
    {
        if (!is_null($this->received_amount)) {
            return (float) $this->received_amount;
        }

        if ($this->status === 'delivered' || !is_null($this->received_at)) {
            return (float) $this->amount;
        }

        return 0.0;
    }

    public function resolvedSourceDisplay(): ?string
    {
        $type = $this->collection_type;
        $typeLabel = $type
            ? (self::COLLECTION_TYPES[$type] ?? ($type === 'office' ? 'Office / Direct Cash' : ucfirst(str_replace('_', ' ', $type))))
            : null;
        $libName = $this->library?->library_name;
        $detail = trim((string) ($this->collection_source ?? ''));

        if ($type === 'library') {
            $target = $libName ?: $detail;
            if ($libName && $detail && strcasecmp($libName, $detail) !== 0) {
                $target = "{$libName} ({$detail})";
            }
            return $target ? "Library: {$target}" : ($typeLabel ?: null);
        }

        if ($typeLabel && $detail !== '') {
            return "{$typeLabel}: {$detail}";
        }

        return $detail !== '' ? $detail : $typeLabel;
    }
}
