<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrRecord extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['details'=>'array','history'=>'array','starts'=>'date','due'=>'date'];

    public const LABELS = [
        'vacancy'=>'เปิดอัตรา', 'hire'=>'รับเข้า', 'exit'=>'พ้นสภาพ',
        'license'=>'เอกสาร / ท.พ.7 / ท.พ.12 / พ.ร.บ. / ภาษีรถ',
        'probation'=>'ทดลองงาน', 'training'=>'แผนอบรม / ปฐมนิเทศ',
        'handbook'=>'คู่มือและระเบียบ', 'holiday'=>'วันหยุดบริษัท',
        'consent'=>'ความยินยอมและระยะเก็บข้อมูล', 'hold'=>'กันค่าจ้าง',
        'discipline'=>'วินัย', 'handoff'=>'ส่งต่องาน', 'card'=>'บัตรพนักงาน',
        'school'=>'ส่งโรงเรียนฝึก', 'sso'=>'แจ้งประกันสังคมเข้า/ออก',
    ];

    public const NEXT = [
        'vacancy'=>['pending'=>'approved','approved'=>'published','published'=>'interview','interview'=>'filled'],
        'training'=>['planned'=>'completed'],
        'discipline'=>['pending'=>'approved'],
        'handoff'=>['pending'=>'completed'],
        'hold'=>['pending'=>'held','held'=>'released'],
        'consent'=>['active'=>'anonymized'],
        'license'=>['active'=>'retired'],
        'school'=>['pending'=>'sent'], 'sso'=>['pending'=>'sent'],
        'card'=>['active'=>'retired'], 'probation'=>['active'=>'completed'],
    ];

    public const STATES = [
        'pending'=>'รอพิจารณา', 'approved'=>'อนุมัติแล้ว','published'=>'ประกาศแล้ว',
        'interview'=>'สัมภาษณ์แล้ว','filled'=>'ปิดอัตรา','planned'=>'วางแผนแล้ว',
        'completed'=>'ดำเนินการแล้ว','held'=>'กันเงินแล้ว','released'=>'ปลดรายการแล้ว',
        'active'=>'ใช้งาน','retired'=>'ยกเลิก','anonymized'=>'ลบข้อมูลระบุตัวตนแล้ว',
        'sent'=>'บันทึกหลักฐานการส่งแล้ว','returned'=>'ส่งกลับแก้ไข',
    ];

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function scopeTenant($query)
    {
        return $query->where('parent_id', parentId());
    }

    public function getAlertAttribute(): bool
    {
        if (!$this->due || !in_array($this->state, ['active','planned','held'], true)) {
            return false;
        }
        $days = ['license'=>(int)($this->details['notice_days'] ?? 60), 'probation'=>10][$this->kind] ?? 0;
        return $this->due->lte(today()->addDays($days));
    }
}
