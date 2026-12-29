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

    public function states()
    {
        return $this->hasMany(UserNotificationState::class);
    }

    /**
     * read_at บนแถวนี้หมายถึงอ่านแล้วสำหรับทุกคนที่ได้รับ ส่วนการอ่านรายคนของแจ้งเตือนบทบาทอยู่ใน states
     */
    public function scopeUnreadBy($query, int $userId)
    {
        return $query->whereNull('read_at')
            ->whereDoesntHave('states', fn ($state) => $state->where('user_id', $userId)->whereNotNull('read_at'));
    }

    public function scopeReadBy($query, int $userId)
    {
        return $query->where(fn ($q) => $q->whereNotNull('read_at')
            ->orWhereHas('states', fn ($state) => $state->where('user_id', $userId)->whereNotNull('read_at')));
    }

    public function scopeNotClearedBy($query, int $userId)
    {
        return $query->whereDoesntHave('states', fn ($state) => $state->where('user_id', $userId)->whereNotNull('cleared_at'));
    }

    public function isReadBy(int $userId): bool
    {
        return $this->read_at !== null
            || $this->states->contains(fn ($state) => $state->user_id === $userId && $state->read_at !== null);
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
