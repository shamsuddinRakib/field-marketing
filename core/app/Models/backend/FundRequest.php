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

    protected $attributes = [
        'status' => 'pending',
    ];

    protected $casts = [
        'amount'      => 'decimal:2',
        'received_at' => 'datetime',
    ];


    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function fundDistribution()
    {
        return $this->hasOne(FundDistribution::class, 'fund_request_id');
    }
}
