<?php

namespace App\Models\backend;

use Illuminate\Database\Eloquent\Model;

class WebsiteSetting extends Model
{
    protected $table = 'website_settings';
    
    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    protected static function booted(): void
    {
        static::saved(fn () => forget_mr_location_distance());
        static::deleted(fn () => forget_mr_location_distance());
    }
}

