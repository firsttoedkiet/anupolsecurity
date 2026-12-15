<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DisciplinaryAction extends Model
{
    protected $fillable = [
        'parent_id',
        'document_date',
        'accuser_name',
        'accuser_position',
        'accuser_department',
        'accused_name',
        'accused_employee_code',
        'accused_position',
        'accused_department',
        'incident_at',
        'misconduct_description',
        'plea',
        'accused_explanation',
        'accused_response_date',
        'prior_offense_count',
        'last_punishment_result',
        'disciplinary_reasoning',
        'violation_type',
        'violation_clause',
        'offense_occurrence_no',
        'punishment_verbal_warning',
        'punishment_written_warning',
        'punishment_probation_bond',
        'punishment_probation_amount_thb',
        'punishment_compensation',
        'punishment_training',
        'punishment_deduct_insurance',
        'punishment_demotion',
        'punishment_dismissal',
        'punishment_other',
        'punishment_other_detail',
        'supervisor_signed_at',
        'unit_head_signed_at',
        'recipient_stance',
        'recipient_accept_detail',
        'recipient_appeal_detail',
        'punished_signed_at',
        'md_acknowledged_at',
        'accuser_signature_image',
        'accused_signature_image',
        'witness1_signature_image',
        'witness2_signature_image',
        'supervisor_signature_image',
        'unit_head_signature_image',
        'punished_signature_image',
        'managing_director_signature_image',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'document_date' => 'date',
        'incident_at' => 'datetime',
        'accused_response_date' => 'date',
        'prior_offense_count' => 'integer',
        'offense_occurrence_no' => 'integer',
        'punishment_verbal_warning' => 'boolean',
        'punishment_written_warning' => 'boolean',
        'punishment_probation_bond' => 'boolean',
        'punishment_probation_amount_thb' => 'decimal:2',
        'punishment_compensation' => 'boolean',
        'punishment_training' => 'boolean',
        'punishment_deduct_insurance' => 'boolean',
        'punishment_demotion' => 'boolean',
        'punishment_dismissal' => 'boolean',
        'punishment_other' => 'boolean',
        'supervisor_signed_at' => 'date',
        'unit_head_signed_at' => 'date',
        'punished_signed_at' => 'date',
        'md_acknowledged_at' => 'date',
    ];
}
