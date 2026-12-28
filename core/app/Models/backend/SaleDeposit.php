<?php

namespace App\Models\backend;

use Illuminate\Database\Eloquent\Model;

class SaleDeposit extends Model
{
    protected $table = 'sale_amount_deposits';

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'amount'       => 'float',
        'deposit_date' => 'date',
        'approved_at'  => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function representative()
    {
        return $this->hasOne(MarketingRepresentative::class, 'user_id', 'user_id');
    }
}
