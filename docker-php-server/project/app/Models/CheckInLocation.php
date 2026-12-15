<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CheckInLocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'name',
        'instruction',
        'latitude',
        'longitude',
        'radius',
        'is_active',
        'sort_order',
        'team_leader_user_id',
        'deputy_team_leader_user_id',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'is_active' => 'boolean',
    ];

    public function checkInRecords()
    {
        return $this->hasMany(CheckInRecord::class);
    }

    public function assignedUsers()
    {
        return $this->belongsToMany(User::class, 'check_in_location_user', 'check_in_location_id', 'user_id')
            ->withPivot('parent_id')
            ->withTimestamps();
    }

    /**
     * คนรับผิดชอบในการตรวจจุดร่วมในจุดนี้ — มีสิทธิ์ดูยอดรวม (เช็คอินกี่คน/ทั้งหมด ไม่เช็คอินกี่คน)
     */
    public function responsibleUsers()
    {
        return $this->belongsToMany(User::class, 'check_in_location_responsible_user', 'check_in_location_id', 'user_id')
            ->withPivot('parent_id')
            ->withTimestamps();
    }

    public function teamLeader()
    {
        return $this->belongsTo(User::class, 'team_leader_user_id');
    }

    public function deputyTeamLeader()
    {
        return $this->belongsTo(User::class, 'deputy_team_leader_user_id');
    }
}
