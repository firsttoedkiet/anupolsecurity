<?php

namespace Tests\Feature\Patrol;

use App\Models\SiteSurveyInfo;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/** สายตรวจเห็นเฉพาะใบสำรวจของตัวเอง แม้บทบาทจะถูกติ๊กสิทธิ์ใบสำรวจไว้ทุกข้อ */
class PatrolSurveyVisibilityTest extends PatrolTestCase
{
    private const PERMISSIONS = [
        'manage site survey info', 'show site survey info', 'edit site survey info', 'create site survey info',
        'delete site survey info', 'manage patrol site survey', 'manage op site survey',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $ids = array_map(fn ($name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web'])->id, self::PERMISSIONS);
        $this->first->roles()->first()->permissions()->sync($ids);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_patrol_opens_only_own_surveys_on_every_page(): void
    {
        $mine = $this->survey(['patrol_user_id' => $this->first->id, 'status' => 'patrol_assigned', 'establishment_name' => 'Mine Site']);
        $theirs = $this->survey(['patrol_user_id' => $this->second->id, 'status' => 'patrol_assigned', 'establishment_name' => 'Theirs Site']);
        $unassigned = $this->survey(['establishment_name' => 'Unassigned Site']);
        $this->actingAs($this->fresh($this->first));

        foreach (['site-survey-info.index', 'marketing.workflow.patrol.inbox'] as $list) {
            $this->get(route($list))->assertOk()->assertSee('Mine Site')->assertDontSee('Theirs Site')->assertDontSee('Unassigned Site');
        }
        $this->get(route('operations.v24.surveys.index', ['tab' => 'handoffs']))->assertRedirect(route('marketing.workflow.patrol.inbox'));

        foreach (['site-survey-info.show', 'site-survey-info.edit', 'site-survey-info.print', 'marketing.v24.survey.show', 'operations.v24.surveys.show'] as $page) {
            $this->get(route($page, $mine->id))->assertOk();
            $this->get(route($page, $theirs->id))->assertNotFound();
            $this->get(route($page, $unassigned->id))->assertNotFound();
        }
        $this->get('/marketing/reference-preview/survey/' . $mine->id)->assertOk();
        $this->get('/marketing/reference-preview/survey/' . $theirs->id)->assertNotFound();
        $this->put(route('site-survey-info.update', $theirs->id), ['establishment_name' => 'Changed'])->assertNotFound();
        $this->delete(route('site-survey-info.destroy', $theirs->id), ['reason' => 'x'])->assertNotFound();
        $this->assertSame('Theirs Site', $theirs->fresh()->establishment_name);
    }

    public function test_app_lists_only_own_surveys(): void
    {
        $mine = $this->survey(['patrol_user_id' => $this->first->id, 'status' => 'patrol_assigned']);
        $theirs = $this->survey(['patrol_user_id' => $this->second->id, 'status' => 'patrol_assigned']);
        Sanctum::actingAs($this->fresh($this->first));

        $this->getJson('/api/patrol-surveys')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $mine->id);
        $this->getJson('/api/patrol-surveys/' . $theirs->id)->assertNotFound();
    }

    public function test_survey_the_patrol_created_stays_visible_until_someone_else_gets_it(): void
    {
        $created = $this->survey(['requested_by' => $this->first->id]);
        $visible = fn () => SiteSurveyInfo::visibleTo($this->first)->whereKey($created->id)->exists();

        $this->assertTrue($visible());
        $created->update(['patrol_user_id' => $this->second->id]);
        $this->assertFalse($visible());
    }

    public function test_other_roles_still_see_every_survey(): void
    {
        $this->survey(['patrol_user_id' => $this->first->id]);
        $this->survey();

        foreach (['Operations', 'Marketing', 'HR', 'manager'] as $type) {
            $this->assertSame(2, SiteSurveyInfo::where('parent_id', $this->owner->id)
                ->visibleTo($this->user($type, $this->owner->id))->count(), $type);
        }
        $this->assertTrue(SiteSurveyInfo::limitedToOwn($this->user('Test - Patrol2', $this->owner->id)));
    }

    private function fresh(User $user): User
    {
        return User::findOrFail($user->id);
    }
}
