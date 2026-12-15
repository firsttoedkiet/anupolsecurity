<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployerMeetingReportItem extends Model
{
    protected $fillable = [
        'employer_meeting_report_id',
        'sort_order',
        'problem',
        'follow_up',
    ];

    public function employerMeetingReport()
    {
        return $this->belongsTo(EmployerMeetingReport::class);
    }
}
