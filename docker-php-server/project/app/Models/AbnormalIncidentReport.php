<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AbnormalIncidentReport extends Model
{
    public const TITLE_MR = 'mr';

    public const TITLE_MRS = 'mrs';

    public const TITLE_MISS = 'miss';

    /**
     * @return array<string, string>
     */
    public static function reporterTitleLabels(): array
    {
        return [
            self::TITLE_MR => __('abnormal incident reporter title mr'),
            self::TITLE_MRS => __('abnormal incident reporter title mrs'),
            self::TITLE_MISS => __('abnormal incident reporter title miss'),
        ];
    }

    public function displayReporterTitle(): string
    {
        return self::reporterTitleLabels()[$this->reporter_title] ?? $this->reporter_title;
    }

    protected $table = 'abnormal_incident_reports';

    protected $fillable = [
        'parent_id',
        'report_date',
        'recipient',
        'reporter_title',
        'reporter_name',
        'department',
        'building_area',
        'incident_date',
        'incident_time',
        'incident_location',
        'incident_details',
        'attachments_description',
        'damage_info',
        'preliminary_action',
        'future_action',
        'reporter_signature',
        'supervisor_signature',
        'security_admin_signature',
        'management_signature',
    ];

    protected $casts = [
        'report_date' => 'date',
        'incident_date' => 'date',
    ];
}
