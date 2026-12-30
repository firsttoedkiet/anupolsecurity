<?php

namespace Tests\Feature\Patrol;

use App\Models\MarketingWorkflowLog;
use App\Models\SiteSurveyInfo;
use App\Models\StockItem;
use Laravel\Sanctum\Sanctum;

/** Feedback #14: บันทึกผลสำรวจแบบร่าง */
class PatrolSurveyDraftTest extends PatrolTestCase
{
    private function acceptedSurvey(array $attributes = []): SiteSurveyInfo
    {
        return $this->survey($attributes + [
            'status' => 'in_progress', 'patrol_user_id' => $this->first->id, 'patrol_accepted_at' => now(), 'patrol_started_at' => now(),
        ]);
    }

    private function stockItem(string $name): StockItem
    {
        return StockItem::forceCreate(['parent_id' => $this->owner->id, 'name' => $name, 'quantity' => 5]);
    }

    public function test_incomplete_web_draft_is_kept_without_submitting(): void
    {
        $survey = $this->acceptedSurvey();
        $this->actingAs($this->first)->post(route('marketing.workflow.survey.patrol-draft', $survey->id), [
            'guard_headcount' => '', 'shift_info' => '', 'lighting' => 'ไฟส่องสว่างครบ',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $survey->refresh();
        $this->assertSame('in_progress', $survey->status);
        $this->assertSame('ไฟส่องสว่างครบ', $survey->lighting);
        $this->assertNotNull($survey->patrol_draft_saved_at);
        $this->assertNull($survey->surveyor_signature_image);
        $this->assertNull($survey->patrol_submitted_at);
        $this->assertSame(0, $this->notificationCount('survey_patrol_submitted', $survey->id));
        $this->get(route('marketing.v24.patrol.survey', $survey->id))->assertOk()
            ->assertSee('บันทึกร่างล่าสุด')->assertDontSee('กลางวัน 2 นาย / กลางคืน 2 นาย"', false);
        $this->actingAs($this->owner)->get(route('operations.v24.surveys.show', $survey->id))->assertOk()->assertSee('สายตรวจกำลังบันทึกแบบร่าง');
    }

    public function test_repeated_drafts_do_not_duplicate_equipment_and_items_can_be_removed(): void
    {
        $radio = $this->stockItem('วิทยุสื่อสาร');
        $torch = $this->stockItem('ไฟฉาย');
        $survey = $this->acceptedSurvey();
        Sanctum::actingAs($this->first);
        $url = "/api/patrol-surveys/{$survey->id}/draft";
        $payload = [
            'equipment_items' => [
                ['stock_item_id' => $radio->id, 'quantity' => 2, 'unit' => 'เครื่อง'],
                ['stock_item_id' => $torch->id, 'quantity' => 1, 'unit' => 'กระบอก'],
            ],
            'equipment_notes' => 'กรวยจราจร 4 อัน',
        ];
        $expected = 'วิทยุสื่อสาร 2 เครื่อง, ไฟฉาย 1 กระบอก, กรวยจราจร 4 อัน';
        $notes = $this->postJson($url, $payload)->assertOk()->json('data.equipment_notes');
        $this->assertSame($expected, $notes);
        $this->assertSame($expected, $this->postJson($url, ['equipment_notes' => $notes] + $payload)->json('data.equipment_notes'));

        // แก้จำนวน แล้วลบทีละรายการ
        $payload['equipment_items'][0]['quantity'] = 3;
        unset($payload['equipment_items'][1]);
        $this->postJson($url, ['equipment_notes' => $notes] + $payload)->assertOk()
            ->assertJsonPath('data.equipment_notes', 'วิทยุสื่อสาร 3 เครื่อง, กรวยจราจร 4 อัน');

        // หน้าเว็บลบจนหมด เบราว์เซอร์ไม่ส่ง equipment_items มาเลย
        $this->actingAs($this->first)->post(route('marketing.workflow.survey.patrol-draft', $survey->id), [
            'equipment_form' => 1, 'equipment_notes' => 'กรวยจราจร 4 อัน',
        ])->assertSessionHasNoErrors();
        $survey->refresh();
        $this->assertNull($survey->equipment_items);
        $this->assertSame('กรวยจราจร 4 อัน', $survey->equipment_notes);
        // บันทึกติดกันสี่ครั้งเก็บประวัติบรรทัดเดียว
        $this->assertSame(1, MarketingWorkflowLog::where('subject_type', 'site_survey')->where('subject_id', $survey->id)
            ->where('action', 'like', 'patrol_save_draft%')->count());
    }

    public function test_mobile_draft_and_submit_keep_answers_entered_on_the_web(): void
    {
        $survey = $this->acceptedSurvey(['area_size' => '5 ไร่', 'lighting' => 'ครบ', 'latitude' => '13.700000', 'longitude' => '100.500000']);
        Sanctum::actingAs($this->first);
        $mobile = ['guard_headcount' => null, 'shift_info' => null, 'special_points' => 'ประตูหลัง', 'equipment_items' => [], 'latitude' => null, 'longitude' => null];
        $this->postJson("/api/patrol-surveys/{$survey->id}/draft", $mobile)->assertOk()->assertJsonPath('data.status', 'in_progress');
        $this->postJson("/api/patrol-surveys/{$survey->id}/submit", $mobile)->assertStatus(422);
        $this->postJson("/api/patrol-surveys/{$survey->id}/submit", ['guard_headcount' => 3, 'shift_info' => 'กลางคืน'] + $mobile)->assertOk();

        $survey->refresh();
        $this->assertSame(['5 ไร่', 'ครบ', 'ประตูหลัง'], [$survey->area_size, $survey->lighting, $survey->special_points]);
        $this->assertEquals(13.7, (float) $survey->latitude);
        $this->assertSame('patrol_completed', $survey->status);
        $this->assertNotNull($survey->surveyed_at);
        $this->assertNull($survey->patrol_draft_saved_at);
        $this->assertGreaterThan(0, $this->notificationCount('survey_patrol_submitted', $survey->id));
    }

    public function test_draft_is_refused_after_submission_for_others_and_for_foreign_stock(): void
    {
        Sanctum::actingAs($this->first);
        foreach (['patrol_completed', 'returned'] as $status) {
            $survey = $this->acceptedSurvey(['status' => $status]);
            $this->postJson("/api/patrol-surveys/{$survey->id}/draft", [])->assertStatus(422);
        }
        $open = $this->acceptedSurvey();
        $foreign = StockItem::forceCreate(['parent_id' => $this->user('owner', 0)->id, 'name' => 'ของบริษัทอื่น', 'quantity' => 1]);
        $this->postJson("/api/patrol-surveys/{$open->id}/draft", ['equipment_items' => [['stock_item_id' => $foreign->id]]])->assertStatus(422);

        Sanctum::actingAs($this->second);
        $this->postJson("/api/patrol-surveys/{$open->id}/draft", [])->assertForbidden();
        $this->actingAs($this->second)->post(route('marketing.workflow.survey.patrol-draft', $open->id), [])->assertForbidden();
        $this->assertNull($open->refresh()->patrol_draft_saved_at);
    }
}
