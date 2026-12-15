<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DutyTimeType extends Model
{
    use HasFactory;
    protected $fillable=[
        'type',
        'parent_id',
    ];
}
