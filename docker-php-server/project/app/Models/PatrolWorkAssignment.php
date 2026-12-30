<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PatrolWorkAssignment extends Model
{
    protected $table = 'patrol_work_assignments';

    protected $fillable = [
        'parent_id',
        'user_id',
        'assigned_by',
        'applies_to_all_sites',
        'start_date',
        'end_date',
        'notes',
        'accepted_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'applies_to_all_sites' => 'boolean',
        'accepted_at' => 'datetime',
    ];

    public function assigneeUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * ไซต์ที่มอบหมาย (ว่างเมื่อ applies_to_all_sites = true)
     */
    public function sites(): BelongsToMany
    {
        return $this->belongsToMany(
            ClientLocation::class,
            'patrol_work_assignment_sites',
            'patrol_work_assignment_id',
            'client_location_id'
        );
    }
}
