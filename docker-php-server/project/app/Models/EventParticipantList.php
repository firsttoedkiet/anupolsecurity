<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventParticipantList extends Model
{
    protected $fillable = [
        'parent_id',
        'course_name',
        'event_date',
        'event_time',
        'location',
        'instructor_name',
        'eval_method_exam',
        'eval_method_practical',
        'eval_method_activity',
        'eval_method_other_detail',
        'participants',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'event_date' => 'date',
        'eval_method_exam' => 'boolean',
        'eval_method_practical' => 'boolean',
        'eval_method_activity' => 'boolean',
        'participants' => 'array',
    ];
}
