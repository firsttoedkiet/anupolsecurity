<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyIncidentReport extends Model
{
    protected $fillable = [
        'parent_id',
        'guard_id',
        'report_date',
        'unit_name',
        'recipient',
        'reporter_name',
        'reporter_position',
        'duty_start_time',
        'duty_end_time',
        'staff_names',
        'signed_attachment',
        'team_leader_signature',
        'employer_manager_signature',
        'duty_sender_signature',
        'duty_receiver_signature',
    ];

    protected $casts = [
        'report_date' => 'date',
        'staff_names' => 'array',
    ];

    public function entries()
    {
        return $this->hasMany(DailyIncidentReportEntry::class)->orderBy('sort_order');
    }

    public function guardUser()
    {
        return $this->belongsTo(User::class, 'guard_id', 'id');
    }
}
