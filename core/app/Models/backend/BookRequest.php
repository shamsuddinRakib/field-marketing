<?php

namespace App\Models\backend;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;


class BookRequest extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'received' => 'Received',
        'rejected' => 'Rejected',
    ];

    public const REQUEST_TYPES = [
        'specimen' => 'Specimen Copy',
        'sale' => 'Sale Copy',
    ];

    protected $fillable = [
        'marketing_representative_id',
        'product_distribution_id',
        'request_group_id',
        'request_type',
        'phone',
        'upazila_id',
        'district_id',
        'division_id',
        'courier_service',
        // 'product_id',
        'quantity',
        'note',
        'request_date',
        'status',
        'received_at',
        'received_note',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'request_date' => 'date',
        'received_at' => 'datetime',
    ];

    public function representative(): BelongsTo
    {
        return $this->belongsTo(MarketingRepresentative::class, 'marketing_representative_id');
    }

    public function upazila(): BelongsTo
    {
        return $this->belongsTo(Upazila::class, 'upazila_id');
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'district_id', 'district_id');
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'division_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function requestTypeLabel(): string
    {
        return self::REQUEST_TYPES[$this->request_type] ?? ucfirst((string) ($this->request_type ?? 'specimen'));
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookRequestItem::class, 'book_request_id');
    }

    public function distribution(): BelongsTo
    {
        return $this->belongsTo(ProductDistribution::class, 'product_distribution_id');
    }
}
