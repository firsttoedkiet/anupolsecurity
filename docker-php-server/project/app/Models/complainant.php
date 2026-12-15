<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class complainant extends Model
{
    use HasFactory;

    protected $fillable = [
        'reported_by_id',
        'against_id',
        'title',
        'description',
        'priority',
        'status',
        'parent_id'
    ];


    public function complainantAttachments()
    {
        return $this->hasMany(ComplainantattAchment::class, 'complaint_id', 'id');
    }

    public function reportedUserData()
    {
        return $this->hasOne(User::class, 'id', 'reported_by_id');
    }

    public function againstUserData()
    {
        return $this->hasOne(User::class, 'id', 'against_id');
    }
}
