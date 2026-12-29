<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** สถานะอ่านและล้างแจ้งเตือนของผู้ใช้แต่ละคน */
class UserNotificationState extends Model
{
    protected $fillable = ['user_notification_id', 'user_id', 'read_at', 'cleared_at'];

    protected $casts = [
        'user_notification_id' => 'integer',
        'user_id' => 'integer',
        'read_at' => 'datetime',
        'cleared_at' => 'datetime',
    ];
}
