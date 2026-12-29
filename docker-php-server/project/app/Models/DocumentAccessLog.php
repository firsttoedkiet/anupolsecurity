<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** ใครเปิด/ดาวน์โหลดไฟล์แนบใด เมื่อไหร่ (TOR SYS-12 ประวัติการเข้าถึง) */
class DocumentAccessLog extends Model
{
    public const ACTION_DOWNLOAD = 'download';

    protected $table = 'document_access_logs';

    protected $fillable = [
        'parent_id',
        'module_key',
        'record_id',
        'file_col',
        'user_id',
        'action',
        'ip',
    ];
}
