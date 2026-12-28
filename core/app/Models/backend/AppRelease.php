<?php

namespace App\Models\backend;

use Illuminate\Database\Eloquent\Model;

class AppRelease extends Model
{
    protected $table = 'app_releases';

    protected $fillable = [
        'app_name',
        'version_name',
        'version_code',
        'file_name',
        'file_path',
        'file_size',
        'short_code',
        'release_notes',
        'is_active',
        'download_count',
        'uploaded_by',
    ];

    protected $casts = [
        'is_active'      => 'boolean',
        'version_code'   => 'string',
        'file_size'      => 'integer',
        'download_count' => 'integer',
        'uploaded_by'    => 'integer',
    ];

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function formattedSize(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }

    public function shortUrl(): string
    {
        return route('app-releases.download-code', $this->short_code);
    }
}
