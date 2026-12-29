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

    protected $appends = [
        'attachment_url',
    ];

    public function getAttachmentUrlAttribute(): ?string
    {
        return !empty($this->attachment) ? asset($this->attachment) : null;
    }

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

    /**
     * Remaining spot sale cash an MR can deposit (approved spot sales minus approved & pending deposits).
     */
    public static function availableCashForUser(int $userId, ?int $excludeDepositId = null): float
    {
        $totalSpotSale = (float) SpotSale::where('user_id', $userId)
            ->where('status', 'approved')
            ->sum('total');

        $committedQuery = self::where('user_id', $userId)
            ->whereIn('status', ['approved', 'pending']);

        if ($excludeDepositId !== null) {
            $committedQuery->where('id', '!=', $excludeDepositId);
        }

        $totalCommitted = (float) $committedQuery->sum('amount');

        return max(0.0, round($totalSpotSale - $totalCommitted, 2));
    }
}
