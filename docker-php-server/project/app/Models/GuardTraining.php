<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GuardTraining extends Model
{
    use HasFactory;

    protected $fillable=[
        'user_id',
        'title',
        'start_date',
        'end_date',
        'status',
    ];

    public function users()
    {
        return $this->hasOne('App\Models\User','id','user_id');
    }
}
