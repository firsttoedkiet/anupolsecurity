<?php

namespace Tests\Feature;

use App\Models\SiteSurveyInfo;
use App\Models\StockItem;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PatrolSiteSurveyMobileApiTest extends TestCase
{
    public function test_patrol_mobile_api_list_detail_accept_submit_and_block_duplicate(): void
    {
        // Self-provisioned patrol user so the test runs on any migrated DB
        $patrol = User::where('email', 'test.patrol@anupol.local')->first();
        if (!$patrol) {
            $patrol = User::create([
                'name' => 'Patrol Mobile Test',
                'email' => 'test.patrol@anupol.local',
                'password' => bcrypt('secret123'),
                'type' => 'Patrol',
                'parent_id' => 1,
                'lang' => 'thai',
                'is_active' => 1,
                'email_verified_at' => now(),
            ]);
            $patrol->assignRole('Patrol');
        }

        $parentId = (int) ($patrol->parent_id ?: 1);
        $stockItem = StockItem::where('parent_id', $parentId)->first();

        $survey = SiteSurveyInfo::create([
            'parent_id' => $parentId,
            'survey_no' => 'SV-MOB-' . substr(uniqid(), -6),
            'establishment_name' => 'บริษัท ทดสอบโมบาย จำกัด',
            'location' => '88 ถ.พระราม 9 กรุงเทพฯ',
            'contact_phone' => '0899999999',
            'status' => 'patrol_assigned',
            'patrol_user_id' => $patrol->id,
        ]);

        try {
            Sanctum::actingAs($patrol);

            // 1. List assigned surveys
            $listRes = $this->getJson('/api/patrol-surveys?status=pending');
            $listRes->assertOk()->assertJsonPath('success', true);
            $ids = collect($listRes->json('data'))->pluck('id')->all();
            $this->assertContains($survey->id, $ids);

            // 2. Detail + stock items
            $showRes = $this->getJson('/api/patrol-surveys/' . $survey->id);
            $showRes->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.id', $survey->id)
                ->assertJsonPath('data.can_accept', true);

            // OP can open the survey but cannot accept or submit for the assigned patrol
            $op = User::where('type', 'Operations')->where('parent_id', $parentId)->first();
            if ($op) {
                Sanctum::actingAs($op);
                $this->getJson('/api/patrol-surveys/' . $survey->id)->assertOk()->assertJsonPath('data.can_accept', false);
                $this->postJson('/api/patrol-surveys/' . $survey->id . '/accept')->assertForbidden();
                $this->postJson('/api/patrol-surveys/' . $survey->id . '/submit')->assertForbidden();
                Sanctum::actingAs($patrol);
            }

            // 3. Accept survey
            $acceptRes = $this->postJson('/api/patrol-surveys/' . $survey->id . '/accept');
            $acceptRes->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.status', 'in_progress');

            // 4. Submit survey result with real stock item & GPS
            $payload = [
                'guard_headcount' => 4,
                'shift_info' => 'กลางวัน 2 นาย / กลางคืน 2 นาย',
                'special_points' => 'จุดจราจร 1 จุด',
                'latitude' => 13.7563,
                'longitude' => 100.5018,
                'survey_result_notes' => 'ส่งผลจากแอปมือถือ',
            ];
            if ($stockItem) {
                $payload['equipment_items'] = [
                    ['stock_item_id' => $stockItem->id, 'quantity' => 2, 'unit' => 'เครื่อง'],
                ];
            }

            $submitRes = $this->postJson('/api/patrol-surveys/' . $survey->id . '/submit', $payload);
            $submitRes->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.status', 'patrol_completed')
                ->assertJsonPath('data.is_submitted', true);

            // 5. Duplicate submit must be blocked (422)
            $dupRes = $this->postJson('/api/patrol-surveys/' . $survey->id . '/submit', $payload);
            $dupRes->assertStatus(422)->assertJsonPath('success', false);
        } finally {
            $survey->delete();
        }
    }
}
