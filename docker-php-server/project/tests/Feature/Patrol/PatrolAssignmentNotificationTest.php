<?php

namespace Tests\Feature\Patrol;

use App\Models\PatrolWorkAssignment;
use App\Models\SiteSurveyInfo;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\Marketing\UserNotificationService;
use App\Services\PatrolWorkAssignmentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Feedback #12: สายตรวจได้กระดิ่งเมื่อได้รับงานสำรวจและงานตรวจพื้นที่ */
class PatrolAssignmentNotificationTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;
    private User $first;
    private User $second;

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

    private function user(string $type, int $parentId): User
    {
        return User::forceCreate([
            'name' => 'Patrol Bell', 'email' => uniqid('patrol-bell-') . '@example.test', 'password' => '!', 'type' => $type,
            'lang' => 'thai', 'parent_id' => $parentId, 'is_active' => 1, 'email_verified_at' => now(),
        ]);
    }

    private function survey(array $attributes = []): SiteSurveyInfo
    {
        return SiteSurveyInfo::create($attributes + [
            'parent_id' => $this->owner->id, 'survey_no' => uniqid('SV-BELL-'),
            'establishment_name' => 'Bell Site', 'location' => 'Bangkok', 'status' => 'requested',
        ]);
    }

    private function assign(SiteSurveyInfo $survey, User $patrol): void
    {
        $this->actingAs($this->owner)
            ->post(route('marketing.workflow.survey.assign-patrol', $survey->id), ['patrol_user_id' => $patrol->id])
            ->assertSessionHasNoErrors()->assertRedirect();
    }

    /** @return \Illuminate\Support\Collection<int, UserNotification> */
    private function sent(User $user, string $type)
    {
        return UserNotification::where('user_id', $user->id)->where('type', $type)->orderBy('id')->get();
    }

    public function test_survey_assignment_and_reassignment_notify_the_right_patrol(): void
    {
        $survey = $this->survey();
        $this->assign($survey, $this->first);

        $assigned = $this->sent($this->first, 'survey_assigned_patrol');
        $this->assertCount(1, $assigned);
        $this->assertSame('warn', $assigned[0]->severity);
        $this->assertSame(route('marketing.v24.patrol.survey', $survey->id), $assigned[0]->action_url);
        $this->actingAs($this->first)->get($assigned[0]->action_url)->assertOk();

        $this->assign($survey, $this->first);
        $this->assertCount(0, $this->sent($this->first, 'survey_reassigned_away'));

        $this->assign($survey, $this->second);
        $this->assertCount(1, $this->sent($this->second, 'survey_assigned_patrol'));
        $away = $this->sent($this->first, 'survey_reassigned_away');
        $this->assertCount(1, $away);
        $this->actingAs($this->first)->get($away[0]->action_url)->assertOk();
    }

    public function test_returned_survey_links_to_the_patrol_form(): void
    {
        $survey = $this->survey(['status' => 'patrol_completed', 'patrol_user_id' => $this->first->id]);
        $this->actingAs($this->owner)->post(route('marketing.workflow.survey.op-review', $survey->id), [
            'decision' => 'return', 'op_review_note' => 'ขอรูปเพิ่ม',
        ])->assertSessionHasNoErrors();

        $returned = $this->sent($this->first, 'survey_op_returned');
        $this->assertCount(1, $returned);
        $this->assertSame('warn', $returned[0]->severity);
        $this->assertSame(route('marketing.v24.patrol.survey', $survey->id), $returned[0]->action_url);
    }

    public function test_daily_patrol_work_notifies_once_per_person_and_only_on_change(): void
    {
        $this->actingAs($this->owner);
        $service = app(PatrolWorkAssignmentService::class);
        $input = ['all_sites' => true, 'start_date' => '2027-01-04', 'end_date' => '2027-01-08', 'notes' => 'เข้มประตูหลัง'];

        $service->createBulk($this->owner->id, $input + ['user_ids' => [$this->first->id, $this->second->id]]);
        $sent = $this->sent($this->first, 'patrol_work_assigned');
        $this->assertCount(1, $sent);
        $this->assertCount(1, $this->sent($this->second, 'patrol_work_assigned'));
        $this->assertStringContainsString('04/01/2570 - 08/01/2570', $sent[0]->body);
        $this->assertStringContainsString('เข้มประตูหลัง', $sent[0]->body);

        $row = PatrolWorkAssignment::where('user_id', $this->first->id)->firstOrFail();
        $service->updateAssignment($row, $this->owner->id, $input + ['user_id' => $this->first->id]);
        $this->assertCount(1, $this->sent($this->first, 'patrol_work_assigned'));

        $service->updateAssignment($row, $this->owner->id, ['end_date' => '2027-01-09', 'user_id' => $this->first->id] + $input);
        $this->assertCount(2, $this->sent($this->first, 'patrol_work_assigned'));

        $service->updateAssignment($row, $this->owner->id, ['end_date' => '2027-01-09', 'user_id' => $this->second->id] + $input);
        $this->assertCount(2, $this->sent($this->second, 'patrol_work_assigned'));
        $this->assertCount(1, $this->sent($this->first, 'patrol_work_reassigned_away'));
    }

    public function test_day_off_split_still_sends_one_notification(): void
    {
        $this->actingAs($this->owner);
        $this->mock(\App\Services\SchedulingRangeExcludingDayOffService::class, function ($mock): void {
            $mock->shouldReceive('workSegmentsExcludingDayOffs')->andReturn([
                ['start' => '2027-01-04', 'end' => '2027-01-05'], ['start' => '2027-01-07', 'end' => '2027-01-07'],
            ]);
            $mock->shouldReceive('overlappingDayOffRangesInScheduleRange')->andReturn([]);
        });
        app(PatrolWorkAssignmentService::class)->createBulk($this->owner->id, [
            'user_ids' => [$this->first->id], 'all_sites' => true, 'start_date' => '2027-01-04', 'end_date' => '2027-01-07',
        ]);

        $this->assertSame(2, PatrolWorkAssignment::where('user_id', $this->first->id)->count());
        $sent = $this->sent($this->first, 'patrol_work_assigned');
        $this->assertCount(1, $sent);
        $this->assertStringContainsString('04/01/2570 - 05/01/2570, 07/01/2570', $sent[0]->body);
    }

    public function test_mobile_api_lists_routes_reads_and_isolates_companies(): void
    {
        $this->getJson('/api/notifications')->assertUnauthorized();

        $survey = $this->survey();
        $this->assign($survey, $this->first);
        $service = app(UserNotificationService::class);
        $service->sendToUser($this->owner->id, $this->first->id, 'patrol_work_assigned', 'งานตรวจ', null, null, 'patrol_work_assignments', 1);
        $service->sendToUser($this->owner->id, $this->first->id, 'other', 'อื่น ๆ');
        // ชื่อบทบาทเดียวกันแต่คนละบริษัท
        $foreign = $service->sendToRole($this->user('owner', 0)->id, 'Patrol', 'other', 'ของบริษัทอื่น');

        Sanctum::actingAs($this->first);
        $items = collect($this->getJson('/api/notifications')->assertOk()->assertJsonPath('unread_count', 3)->json('items'))->keyBy('type');
        $this->assertCount(3, $items);
        $this->assertSame('/patrol-surveys/' . $survey->id, $items['survey_assigned_patrol']['mobile_route']);
        $this->assertSame('/mobile/guard/home', $items['patrol_work_assigned']['mobile_route']);
        $this->assertNull($items['other']['mobile_route']);

        $id = $items['survey_assigned_patrol']['id'];
        $this->postJson("/api/notifications/{$foreign->id}/read")->assertNotFound();
        $this->postJson("/api/notifications/{$id}/read")->assertOk()->assertJsonPath('unread_count', 2);
        $this->postJson("/api/notifications/{$id}/read")->assertOk()->assertJsonPath('unread_count', 2);
        $this->postJson('/api/notifications/read-all')->assertOk()->assertJsonPath('unread_count', 0);
        $this->getJson('/api/notifications/unread-count')->assertOk()->assertJsonPath('unread_count', 0);
        $this->assertNull($foreign->refresh()->read_at);

        // ย้ายงานแล้ว แจ้งเตือนเดิมต้องไม่พาไปใบที่เปิดไม่ได้
        $this->assign($survey, $this->second);
        Sanctum::actingAs($this->first);
        $routes = collect($this->getJson('/api/notifications')->json('items'))
            ->whereIn('type', ['survey_assigned_patrol', 'survey_reassigned_away'])->pluck('mobile_route')->unique()->values()->all();
        $this->assertSame(['/patrol-surveys'], $routes);
    }
}
