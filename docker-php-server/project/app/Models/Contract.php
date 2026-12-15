<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contract extends Model
{
    protected $fillable = [
        'user_id',
        'contract',
        'attachments',
        'parent_id',
    ];

    protected $casts = [
        'attachments' => 'array',
    ];

    /**
     * รายชื่อไฟล์แนบที่เก็บใน storage (upload/contract/)
     *
     * @return array<int, string>
     */
    public function attachmentList(): array
    {
        $a = $this->attachments;
        if (! is_array($a)) {
            return [];
        }

        return array_values(array_filter(array_map(static function ($v): string {
            return is_string($v) ? trim($v) : '';
        }, $a)));
    }

    public function usedData()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }
}
