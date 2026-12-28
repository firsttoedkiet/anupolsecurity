<?php

namespace Tests\Feature;

use App\Models\SiteSurveyInfo;
use App\Services\SiteSurveyInfoService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SiteSurveyInfoValidationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_empty_submit_to_op_fails_validation_and_does_not_create_record(): void
    {
        if (! Schema::hasTable('site_survey_infos')) {
            $this->markTestSkipped('site_survey_infos table not migrated.');
        }

        $service = app(SiteSurveyInfoService::class);
        $beforeCount = SiteSurveyInfo::query()->count();

        $request = Request::create('/site-survey-info', 'POST', [
            'submit_action' => 'submit',
            'establishment_name' => '',
            'location' => '',
        ]);

        $thrown = false;
        try {
            $service->createForParent(1, $request);
        } catch (ValidationException $e) {
            $thrown = true;
            $errors = $e->errors();
            $this->assertArrayHasKey('establishment_name', $errors);
            $this->assertArrayHasKey('location', $errors);
            $this->assertStringContainsString('ชื่อสถานประกอบการ', $errors['establishment_name'][0]);
            $this->assertStringContainsString('สถานที่ตั้ง', $errors['location'][0]);
        }

        $this->assertTrue($thrown, 'Empty submit to OP must fail validation.');
        $this->assertSame($beforeCount, SiteSurveyInfo::query()->count());
    }

    public function test_draft_save_allows_minimal_fields_and_sets_draft_status(): void
    {
        if (! Schema::hasTable('site_survey_infos')) {
            $this->markTestSkipped('site_survey_infos table not migrated.');
        }

        $service = app(SiteSurveyInfoService::class);

        $request = Request::create('/site-survey-info', 'POST', [
            'submit_action' => 'draft',
            'establishment_name' => 'ร่างสำรวจชั่วคราว',
        ]);

        $record = $service->createForParent(1, $request);

        $this->assertNotNull($record->id);
        $this->assertSame('ร่างสำรวจชั่วคราว', $record->establishment_name);
        if (Schema::hasColumn('site_survey_infos', 'status')) {
            $this->assertSame('draft', $record->status);
        }
    }

    public function test_valid_submit_to_op_creates_requested_survey(): void
    {
        if (! Schema::hasTable('site_survey_infos')) {
            $this->markTestSkipped('site_survey_infos table not migrated.');
        }

        $service = app(SiteSurveyInfoService::class);

        $request = Request::create('/site-survey-info', 'POST', [
            'submit_action' => 'submit',
            'establishment_name' => 'บริษัท ทดสอบ รปภ. จำกัด',
            'location' => '123 ถนนสุขุมวิท กรุงเทพฯ',
        ]);

        $record = $service->createForParent(1, $request);

        $this->assertNotNull($record->id);
        $this->assertSame('บริษัท ทดสอบ รปภ. จำกัด', $record->establishment_name);
        $this->assertSame('123 ถนนสุขุมวิท กรุงเทพฯ', $record->location);
        if (Schema::hasColumn('site_survey_infos', 'status')) {
            $this->assertSame(SiteSurveyInfo::STATUS_REQUESTED, $record->status);
        }
    }
}
