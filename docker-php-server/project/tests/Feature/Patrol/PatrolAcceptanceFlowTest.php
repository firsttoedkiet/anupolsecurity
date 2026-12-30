<?php

namespace Tests\Feature\Patrol;

use App\Models\PatrolWorkAssignment;
use App\Services\PatrolWorkAssignmentService;
use App\Services\PatrolWorkMobileService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;

/** Feedback #13: สายตรวจต้องกดรับงานก่อนกรอกผลหรือเช็คอิน */
class PatrolAcceptanceFlowTest extends PatrolTestCase
{
    private const RESULT = ['guard_headcount' => 2, 'shift_info' => 'กลางวัน'];

    public function test_results_are_rejected_until_the_job_is_accepted(): void
    {
        $survey = $this->survey();
        $this->assign($survey, $this->first);
        $this->assertNotNull($survey->refresh()->patrol_assigned_at);

        $this->actingAs($this->first)
            ->post(route('marketing.workflow.survey.patrol-submit', $survey->id), self::RESULT)->assertSessionHas('error');
        $this->post(route('marketing.workflow.survey.patrol-draft', $survey->id), self::RESULT)->assertSessionHas('error');
        Sanctum::actingAs($this->first);
        $this->postJson("/api/patrol-surveys/{$survey->id}/submit", self::RESULT)->assertStatus(422);
        $this->postJson("/api/patrol-surveys/{$survey->id}/draft", self::RESULT)->assertStatus(422);
        $this->assertSame('patrol_assigned', $survey->refresh()->status);
        $this->assertNull($survey->guard_headcount);

        $this->getJson("/api/patrol-surveys/{$survey->id}")
            ->assertJsonPath('data.must_accept_before_edit', true)->assertJsonPath('data.is_accepted', false);
        $this->postJson("/api/patrol-surveys/{$survey->id}/accept")->assertOk()
            ->assertJsonPath('data.is_accepted', true)->assertJsonPath('data.status', 'in_progress');
        $survey->refresh();
        $this->assertNotNull($survey->patrol_accepted_at);
        $this->assertNotNull($survey->patrol_started_at);
        $sent = $this->notificationCount('survey_patrol_accepted', $survey->id);
        $this->assertGreaterThan(0, $sent);

        // กดซ้ำไม่เปลี่ยนเวลาและไม่แจ้งซ้ำ
        $this->postJson("/api/patrol-surveys/{$survey->id}/accept")->assertStatus(422);
        $this->assertSame($sent, $this->notificationCount('survey_patrol_accepted', $survey->id));
        $this->postJson("/api/patrol-surveys/{$survey->id}/submit", self::RESULT)->assertOk();
    }

    public function test_reassigning_and_returning_require_a_new_acceptance(): void
    {
        $survey = $this->survey();
        $this->assign($survey, $this->first);
        $this->actingAs($this->first)->post(route('marketing.workflow.survey.patrol-accept', $survey->id))->assertSessionHas('success');
        $firstAccepted = Carbon::parse($survey->refresh()->patrol_accepted_at);

        $this->assign($survey, $this->second);
        $survey->refresh();
        $this->assertNull($survey->patrol_accepted_at);
        $this->assertSame('patrol_assigned', $survey->status);
        $this->actingAs($this->first)->post(route('marketing.workflow.survey.patrol-accept', $survey->id))->assertForbidden();

        Carbon::setTestNow($firstAccepted->copy()->addHour());
        $this->actingAs($this->second)->post(route('marketing.workflow.survey.patrol-accept', $survey->id))->assertSessionHas('success');
        $this->post(route('marketing.workflow.survey.patrol-submit', $survey->id), self::RESULT)->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->post(route('marketing.workflow.survey.op-review', $survey->id), [
            'decision' => 'return', 'op_review_note' => 'ขอรายละเอียดเพิ่ม',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->second)->get(route('marketing.v24.patrol.survey', $survey->id))->assertOk()->assertSee('รับทราบ/รับงานแก้ไข');
        $this->post(route('marketing.workflow.survey.patrol-submit', $survey->id), self::RESULT)->assertSessionHas('error');
        Carbon::setTestNow($firstAccepted->copy()->addHours(3));
        $this->post(route('marketing.workflow.survey.patrol-accept', $survey->id))->assertSessionHas('success');
        $this->assertTrue($survey->refresh()->patrol_accepted_at->equalTo($firstAccepted->copy()->addHours(3)->startOfSecond()));
        $this->post(route('marketing.workflow.survey.patrol-submit', $survey->id), self::RESULT)->assertSessionHas('success');
        Carbon::setTestNow();
    }

    public function test_operations_pages_show_acceptance_and_other_companies_cannot_be_assigned(): void
    {
        $survey = $this->survey();
        $outsider = $this->user('Patrol', $this->user('owner', 0)->id);
        $this->actingAs($this->owner)
            ->post(route('marketing.workflow.survey.assign-patrol', $survey->id), ['patrol_user_id' => $outsider->id])
            ->assertSessionHasErrors('patrol_user_id');

        $this->assign($survey, $this->first);
        $this->get(route('operations.v24.surveys.index'))->assertOk()->assertSee('รอสายตรวจรับงาน');
        $this->actingAs($this->first)->post(route('marketing.workflow.survey.patrol-accept', $survey->id));
        $acceptedAt = btDate($survey->refresh()->patrol_accepted_at, 'd/m/Y H:i');
        $this->actingAs($this->owner)->get(route('operations.v24.surveys.index', ['status' => 'in_progress']))
            ->assertOk()->assertSee('รับเมื่อ ' . $acceptedAt);
        $this->get(route('operations.v24.surveys.show', $survey->id))->assertOk()->assertSee($acceptedAt);
    }

    public function test_daily_patrol_work_must_be_accepted_by_its_owner_before_check_in(): void
    {
        $this->actingAs($this->owner);
        $service = app(PatrolWorkAssignmentService::class);
        $today = Carbon::now('Asia/Bangkok')->toDateString();
        $input = ['all_sites' => true, 'start_date' => $today, 'end_date' => $today];
        $service->createBulk($this->owner->id, $input + ['user_ids' => [$this->first->id]]);
        $row = PatrolWorkAssignment::where('user_id', $this->first->id)->firstOrFail();
        $this->assertSame($this->owner->id, (int) $row->assigned_by);
        $this->owner->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('manage patrol work', 'web'));
        $this->get(route('patrol-work.assignments.index'))->assertOk()->assertSee('รอรับงาน');

        Sanctum::actingAs($this->second);
        $this->postJson("/api/patrol-work/mobile/assignments/{$row->id}/accept")->assertForbidden();

        Sanctum::actingAs($this->first);
        $this->getJson('/api/patrol-work/mobile/today')->assertOk()->assertJsonPath('data.assignments.0.needs_accept', true);
        $this->assertSame('assignment', $this->checkInError());
        $this->postJson("/api/patrol-work/mobile/assignments/{$row->id}/accept")->assertOk()->assertJsonPath('data.needs_accept', false);
        $acceptedAt = $row->refresh()->accepted_at;
        $this->assertNotNull($acceptedAt);
        // ผ่านขั้นรับงานแล้ว จึงไปติดที่ไซต์ซึ่งไม่มีจริง
        $this->assertSame('client_location_id', $this->checkInError());

        // แก้เฉพาะหมายเหตุไม่ต้องรับใหม่ เปลี่ยนวันหรือเปลี่ยนคนต้องรับใหม่
        $this->actingAs($this->owner);
        $service->updateAssignment($row, $this->owner->id, $input + ['user_id' => $this->first->id, 'notes' => 'เพิ่มหมายเหตุ']);
        $this->assertNotNull($row->refresh()->accepted_at);
        $service->updateAssignment($row, $this->owner->id, ['end_date' => Carbon::parse($today)->addDay()->toDateString(), 'user_id' => $this->first->id] + $input);
        $this->assertNull($row->refresh()->accepted_at);
        $row->update(['accepted_at' => now()]);
        $service->updateAssignment($row, $this->owner->id, $input + ['user_id' => $this->second->id]);
        $this->assertNull($row->refresh()->accepted_at);
    }

    private function checkInError(): string
    {
        try {
            app(PatrolWorkMobileService::class)->checkIn($this->first, 0, 13.7, 100.5, UploadedFile::fake()->create('a.jpg'));
        } catch (ValidationException $e) {
            return (string) array_key_first($e->errors());
        }

        return '';
    }
}
