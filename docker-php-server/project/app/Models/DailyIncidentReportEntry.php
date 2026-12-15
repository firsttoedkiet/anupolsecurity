<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyIncidentReportEntry extends Model
{
    protected $fillable = [
        'daily_incident_report_id',
        'sort_order',
        'incident_date',
        'incident_time',
        'description',
    ];

    protected $casts = [
        'incident_date' => 'date',
    ];

    public function report()
    {
        return $this->belongsTo(DailyIncidentReport::class);
    }
}
