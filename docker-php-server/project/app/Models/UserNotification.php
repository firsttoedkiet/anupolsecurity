<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserNotification extends Model
{
    protected $table = 'user_notifications';

    protected $fillable = [
        'parent_id',
        'user_id',
        'role_name',
        'type',
        'severity',
        'title',
        'body',
        'action_url',
        'related_type',
        'related_id',
        'read_at',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'user_id' => 'integer',
        'related_id' => 'integer',
        'read_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public function scopeForUserOrRoles($query, int $parentId, int $userId, array $roleNames = [])
    {
        return $query->where('parent_id', $parentId)
            ->where(function ($q) use ($userId, $roleNames) {
                $q->where('user_id', $userId);
                if (!empty($roleNames)) {
                    $q->orWhere(function ($rq) use ($roleNames) {
                        $rq->whereNull('user_id')->whereIn('role_name', $roleNames);
                    });
                }
            });
    }
}
