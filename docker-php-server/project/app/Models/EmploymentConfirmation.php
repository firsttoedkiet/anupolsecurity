<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmploymentConfirmation extends Model
{
    protected $fillable = [
        'parent_id',
        'letter_issued_date',
        'work_start_date',
        'agency_name',
        'contract_party_name',
        'contract_party_address',
        'contract_party_phone',
        'contract_party_fax',
        'contract_signatory_name',
        'employer_representative_name',
        'billing_submit_detail',
        'billing_place',
        'billing_contact',
        'cheque_collect_detail',
        'cheque_collect_place',
        'cheque_collect_contact',
        'credit_days',
        'manpower_guards',
        'manpower_team_leaders',
        'rate_guard_baht_month',
        'rate_leader_baht_month',
        'agency_nature',
        'duties_summary',
        'contractor_print_name',
        'employer_print_name',
    ];

    protected $casts = [
        'letter_issued_date' => 'date',
        'work_start_date' => 'date',
        'credit_days' => 'integer',
        'manpower_guards' => 'integer',
        'manpower_team_leaders' => 'integer',
        'rate_guard_baht_month' => 'decimal:2',
        'rate_leader_baht_month' => 'decimal:2',
    ];
}
