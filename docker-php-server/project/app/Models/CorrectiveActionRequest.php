<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CorrectiveActionRequest extends Model
{
    protected $fillable = [
        'parent_id',
        'car_to',
        'document_no',
        'source_complaint',
        'source_complaint_detail',
        'source_internal_audit',
        'source_non_conformity',
        'source_non_conformity_detail',
        'source_ncr',
        'source_ncr_reference',
        'source_procurement',
        'source_procurement_detail',
        'source_other',
        'source_other_detail',
        'nc_severity',
        'nc_description',
        'proposed_by_name',
        'receiver_name',
        'initiation_date',
        'mr_name',
        'mr_ack_date',
        'cause_analysis',
        'responsible_person_name',
        'cap_plan_date',
        'correction_plan',
        'target_completion_date',
        'responsible_confirm_name',
        'responsible_confirm_date',
        'follow_up_result',
        'closure_status',
        'target_completion_date_second',
        'closing_proposed_by_name',
        'closing_proposed_date',
        'closing_mr_name',
        'closing_mr_date',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'source_complaint' => 'boolean',
        'source_internal_audit' => 'boolean',
        'source_non_conformity' => 'boolean',
        'source_ncr' => 'boolean',
        'source_procurement' => 'boolean',
        'source_other' => 'boolean',
        'initiation_date' => 'date',
        'mr_ack_date' => 'date',
        'cap_plan_date' => 'date',
        'target_completion_date' => 'date',
        'responsible_confirm_date' => 'date',
        'target_completion_date_second' => 'date',
        'closing_proposed_date' => 'date',
        'closing_mr_date' => 'date',
    ];
}
