<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExportJob extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_DONE = 'done';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'parent_id',
        'user_id',
        'module',
        'filters',
        'status',
        'file_path',
        'file_name',
        'error',
        'finished_at',
        'expires_at',
    ];

    protected $casts = [
        'filters' => 'array',
        'finished_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isDownloadable(): bool
    {
        return $this->status === self::STATUS_DONE
            && ! empty($this->file_path)
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
