<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientLocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'client_id',
        'site_name',
        'location',
        'site_instruction',
        'latitude',
        'longitude',
        'radius',
        'sub_sites',
        'handoff_status',
        'op_scheduled_at',
        'op_scheduled_by',
        'open_on_public_holidays',
    ];

    protected $casts = [
        'sub_sites' => 'array',
        'op_scheduled_at' => 'datetime',
        'open_on_public_holidays' => 'boolean',
    ];

    /**
     * TOR SYS-05b: หน้างานนี้เปิดทำการวันนักขัตฤกษ์ของบริษัทไหม (default = เปิด = พฤติกรรมเดิม)
     */
    public function openOnPublicHolidays(): bool
    {
        return (bool) ($this->open_on_public_holidays ?? true);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    /**
     * ป้ายสั้นสำหรับตาราง: ชื่อลูกค้า (User) — ไซต์หลัก
     */
    public function mainSiteShortLabel(): string
    {
        $clientName = trim((string) ($this->client?->users?->name ?? ''));
        $site = trim((string) ($this->site_name ?: $this->location ?: ''));
        if ($site === '') {
            $site = __('Site');
        }

        return ($clientName !== '' ? $clientName.' — ' : '').$site;
    }

    /**
     * ป้ายสำหรับ dropdown: ชื่อลูกค้า — ไซต์หลัก (#id)
     */
    public function mainSiteOptionLabel(): string
    {
        return $this->mainSiteShortLabel().' (#'.$this->id.')';
    }
}
