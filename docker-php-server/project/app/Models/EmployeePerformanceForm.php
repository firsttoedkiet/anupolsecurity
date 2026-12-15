<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeePerformanceForm extends Model
{
    public const CRITERIA_COUNT = 10;

    protected $fillable = [
        'parent_id',
        'full_name',
        'employee_code',
        'education',
        'position',
        'department',
        'job_start_date',
        'supervisor_name',
        'probation_from',
        'probation_to',
        'probation_end_date',
        'permanent_appointment_scheduled_date',
        'criteria_total_score',
        'criteria_grade',
        'evaluation_data',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'job_start_date' => 'date',
        'probation_from' => 'date',
        'probation_to' => 'date',
        'probation_end_date' => 'date',
        'permanent_appointment_scheduled_date' => 'date',
        'evaluation_data' => 'array',
    ];

    /**
     * @return list<string> translation keys สำหรับหัวข้อประเมิน 10 ข้อ
     */
    public static function criteriaTranslationKeys(): array
    {
        return [
            'epf_criteria_1',
            'epf_criteria_2',
            'epf_criteria_3',
            'epf_criteria_4',
            'epf_criteria_5',
            'epf_criteria_6',
            'epf_criteria_7',
            'epf_criteria_8',
            'epf_criteria_9',
            'epf_criteria_10',
        ];
    }

    public static function evaluationResultTypes(): array
    {
        return [
            'appoint_permanent',
            'salary_increase',
            'no_adjustment',
            'extend_probation',
            'terminate',
            'other',
        ];
    }
}
