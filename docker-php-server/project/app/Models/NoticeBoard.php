<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NoticeBoard extends Model
{
    protected $fillable = [
        'title',
        'type',
        'description',
        'attachment',
        'thumbnail',
        'parent_id',
    ];

    public const TYPE_URGENT = 'urgent';
    public const TYPE_ANNOUNCEMENT = 'announcement';

    public static function typeLabels(): array
    {
        return [
            self::TYPE_URGENT => __('แจ้งเตือนด่วน'),
            self::TYPE_ANNOUNCEMENT => __('ประกาศ'),
        ];
    }
}
