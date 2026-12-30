<?php

namespace Tests\Feature\Patrol;

use App\Models\SiteSurveyInfo;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** บริษัทสมมติที่มีฝ่ายปฏิบัติการหนึ่งคนและสายตรวจสองคน */
abstract class PatrolTestCase extends TestCase
{
    use DatabaseTransactions;

    protected User $owner;
    protected User $first;
    protected User $second;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->user('owner', 0);
        $role = new Role();
        $role->forceFill([
            'name' => config('patrol.role_name'), 'guard_name' => 'web', 'parent_id' => $this->owner->id,
        ])->save();
        $this->first = $this->user('Patrol', $this->owner->id);
        $this->second = $this->user('Patrol', $this->owner->id);
        $this->first->roles()->attach($role->id);
        $this->second->roles()->attach($role->id);
    }

    protected function user(string $type, int $parentId): User
    {
        return User::forceCreate([
            'name' => 'Patrol Test', 'email' => uniqid('patrol-') . '@example.test', 'password' => '!', 'type' => $type,
            'lang' => 'thai', 'parent_id' => $parentId, 'is_active' => 1, 'email_verified_at' => now(),
        ]);
    }

    protected function survey(array $attributes = []): SiteSurveyInfo
    {
        return SiteSurveyInfo::create($attributes + [
            'parent_id' => $this->owner->id, 'survey_no' => uniqid('SV-PT-'),
            'establishment_name' => 'Patrol Site', 'location' => 'Bangkok', 'status' => 'requested',
        ]);
    }

    protected function assign(SiteSurveyInfo $survey, User $patrol): void
    {
        $this->actingAs($this->owner)
            ->post(route('marketing.workflow.survey.assign-patrol', $survey->id), ['patrol_user_id' => $patrol->id])
            ->assertSessionHasNoErrors()->assertRedirect();
    }

    protected function notificationCount(string $type, int $relatedId): int
    {
        return UserNotification::where('parent_id', $this->owner->id)->where('type', $type)->where('related_id', $relatedId)->count();
    }
}
