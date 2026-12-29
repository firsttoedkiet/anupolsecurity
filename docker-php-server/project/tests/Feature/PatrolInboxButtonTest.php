<?php

namespace Tests\Feature;

use App\Models\SiteSurveyInfo;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * ปุ่มบันทึกผลสำรวจต้องแสดงเฉพาะคนที่เปิดฟอร์มได้จริง
 */
class PatrolInboxButtonTest extends TestCase
{
    use DatabaseTransactions;

    private function user(string $type, int $parentId): User
    {
        return User::forceCreate([
            'name' => 'Inbox ' . $type, 'email' => uniqid('inbox-') . '@example.test', 'password' => '!',
            'type' => $type, 'lang' => 'thai', 'parent_id' => $parentId, 'is_active' => 1, 'email_verified_at' => now(),
        ]);
    }

    public function test_survey_button_matches_who_can_open_the_form(): void
    {
        $owner = $this->user('owner', 0);
        $patrol = $this->user('Patrol', $owner->id);
        $operations = $this->user('Operations', $owner->id);

        foreach (['in_progress', 'patrol_completed'] as $status) {
            $survey = SiteSurveyInfo::create([
                'parent_id' => $owner->id, 'survey_no' => 'SV-BTN-' . uniqid(), 'establishment_name' => 'Button Co.',
                'location' => 'Rayong', 'status' => $status, 'patrol_user_id' => $patrol->id,
            ]);
            $form = route('marketing.v24.patrol.survey', $survey->id);
            $inbox = route('marketing.workflow.patrol.inbox');

            $this->actingAs($operations)->get($inbox)->assertOk()->assertSee($survey->survey_no)->assertDontSee($form);
            $this->get($form)->assertForbidden();

            $this->actingAs($patrol)->get($inbox)->assertOk()->assertSee($form);
            $this->get($form)->assertOk();
        }
    }
}
