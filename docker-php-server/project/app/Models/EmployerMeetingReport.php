<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployerMeetingReport extends Model
{
    protected $fillable = [
        'parent_id',
        'department',
        'meeting_date',
        'meeting_time',
        'employer_attendees',
        'contractor_attendees',
        'contractor_requests',
        'prev_followup_day',
        'prev_followup_month',
        'prev_followup_year',
        'prev_followup',
        'signed_attachment',
        'employer_signature',
        'contractor_signature',
    ];

    protected $casts = [
        'meeting_date' => 'date',
        'employer_attendees' => 'array',
        'contractor_attendees' => 'array',
    ];

    public function items()
    {
        return $this->hasMany(EmployerMeetingReportItem::class)->orderBy('sort_order');
    }
}
