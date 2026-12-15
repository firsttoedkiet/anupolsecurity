<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetIncidentReport extends Model
{
    protected $fillable = [
        'parent_id',
        'client_id',
        'report_date',
        'incident_location',
        'incident_date',
        'incident_time',
        'notification_received_date',
        'notification_received_time',
        'lost_items_count',
        'assets_description',
        'total_amount',
        'total_amount_thai_words',
        'victim_name',
        'victim_phone',
        'case_officer_name',
        'case_officer_phone',
        'related_persons',
        'evidence_daily_report',
        'evidence_special_report',
        'evidence_patrol_report',
        'evidence_entry_exit_log',
        'evidence_incident_map',
        'evidence_photos',
        'evidence_cctv',
        'evidence_other',
        'evidence_other_detail',
        'preliminary_summary',
        'reporter_user_id',
        'reporter_display_name',
        'reporter_signature_path',
    ];

    protected $casts = [
        'client_id' => 'integer',
        'reporter_user_id' => 'integer',
        'report_date' => 'date',
        'incident_date' => 'date',
        'notification_received_date' => 'date',
        'lost_items_count' => 'integer',
        'total_amount' => 'decimal:2',
        'related_persons' => 'array',
        'evidence_daily_report' => 'boolean',
        'evidence_special_report' => 'boolean',
        'evidence_patrol_report' => 'boolean',
        'evidence_entry_exit_log' => 'boolean',
        'evidence_incident_map' => 'boolean',
        'evidence_photos' => 'boolean',
        'evidence_cctv' => 'boolean',
        'evidence_other' => 'boolean',
    ];

    /** ลูกค้า / หน่วยงาน (สถานที่เกิดเหตุ) — เช่นเดียวกับ guard-inspection-report */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    /** ผู้บันทึกรายงาน — ผู้ใช้งานหรือรปภ. (เช่นเดียวกับเจ้าหน้าที่ฝ่ายปฏิบัติการในใบรายงานการตรวจ) */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_user_id');
    }

    public function reporterNameDisplay(): string
    {
        if ($this->reporter_user_id) {
            $name = $this->reporter?->name;
            if ($name !== null && $name !== '') {
                return (string) $name;
            }
        }

        return (string) ($this->reporter_display_name ?? '');
    }

    public function incidentLocationDisplay(): string
    {
        if ($this->client_id) {
            $name = $this->client?->name;
            if ($name !== null && $name !== '') {
                return (string) $name;
            }
        }

        return (string) ($this->incident_location ?? '');
    }

    /**
     * @return array<int, array{name?: string|null, phone?: string|null, involvement?: string|null}>
     */
    public function normalizedRelatedPersons(): array
    {
        $raw = $this->related_persons;
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $row) {
            if (!is_array($row)) {
                continue;
            }
            $out[] = [
                'name' => isset($row['name']) ? (string) $row['name'] : null,
                'phone' => isset($row['phone']) ? (string) $row['phone'] : null,
                'involvement' => isset($row['involvement']) ? (string) $row['involvement'] : null,
            ];
        }

        return $out;
    }
}
