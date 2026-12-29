<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** เวอร์ชันเก่าของไฟล์แนบ ก่อนถูกแทนที่ด้วยการอัปโหลดครั้งใหม่ (TOR SYS-12) */
class DocumentFileVersion extends Model
{
    protected $table = 'document_file_versions';

    protected $fillable = [
        'parent_id',
        'module_key',
        'record_id',
        'file_col',
        'file_path',
        'original_path',
        'file_name',
        'size_bytes',
        'replaced_by',
        'replaced_at',
    ];

    protected $casts = [
        'replaced_at' => 'datetime',
        'size_bytes' => 'integer',
    ];
}
