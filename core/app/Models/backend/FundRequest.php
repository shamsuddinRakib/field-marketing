<?php

namespace App\Models\backend;

use Illuminate\Database\Eloquent\Model;

class FundRequest extends Model
{
    protected $table = 'fund_requests';
    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    public const COLLECTION_TYPES = [
        'library'  => 'Library',
        'bank_mfs' => 'Bank / Mobile Banking (bKash / Nagad)',
        'other'    => 'Other / Custom Source',
    ];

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

    public function representative()
    {
        return $this->belongsTo(MarketingRepresentative::class, 'user_id', 'user_id');
    }

    public function upazila()
    {
        return $this->belongsTo(Upazila::class, 'upazila_id');
    }

    public function district()
    {
        return $this->belongsTo(District::class, 'district_id', 'district_id');
    }

    public function division()
    {
        return $this->belongsTo(Division::class, 'division_id');
    }

    public function library()
    {
        return $this->belongsTo(Library::class, 'library_id');
    }

    public function fundDistribution()
    {
        return $this->hasOne(FundDistribution::class, 'fund_request_id');
    }

    public function isReportedByMr(): bool
    {
        if ($this->status === 'received') {
            return false;
        }

        if (!is_null($this->received_amount) || !is_null($this->received_at)) {
            return true;
        }

        $dist = $this->relationLoaded('fundDistribution') ? $this->fundDistribution : null;
        return $dist !== null
            && $dist->status !== 'delivered'
            && (!is_null($dist->received_amount) || !is_null($dist->received_at));
    }

    public function effectiveReceivedAmount(): float
    {
        if (!is_null($this->received_amount)) {
            return (float) $this->received_amount;
        }

        if ($this->status === 'received' || !is_null($this->received_at)) {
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
