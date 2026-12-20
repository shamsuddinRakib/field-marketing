<?php

namespace App\Models\backend;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;

    protected $table = 'notifications';

    protected $fillable = [
        'title',
        'message',
        'category',
        'audience',
        'target_user_id',
        'reference_id',
        'action_url',
        'priority',
        'is_active',
        'expires_at',
        'created_by',
    ];

    protected $casts = [
        'target_user_id' => 'integer',
        'reference_id' => 'integer',
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
        'created_by' => 'integer',
    ];

    public function targetUser()
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reads()
    {
        return $this->hasMany(NotificationRead::class, 'notification_id');
    }

    public function userRead()
    {
        return $this->hasOne(NotificationRead::class, 'notification_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', 1)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    public function scopeForMr($query, int $userId)
    {
        return $query->where(function ($q) use ($userId) {
            $q->where('audience', 'all_mrs')
                ->orWhere(function ($sub) use ($userId) {
                    $sub->where('audience', 'specific_user')
                        ->where('target_user_id', $userId);
                });
        });
    }

    public function scopeForAdmins($query)
    {
        return $query->where('audience', 'admins');
    }
}
