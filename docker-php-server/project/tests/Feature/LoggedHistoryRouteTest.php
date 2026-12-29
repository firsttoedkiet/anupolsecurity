<?php

namespace Tests\Feature;

use App\Models\LoggedHistory;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** ประวัติการเข้าสู่ระบบดูได้จากหน้ารายการของบริษัทตัวเองเท่านั้น ไม่มีหน้ารายละเอียดที่เปิดด้วยเลข id */
class LoggedHistoryRouteTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    public function test_history_is_listed_per_company_and_has_no_page_by_id(): void
    {
        $owner = $this->makeOwner('เจ้าของ ก', ['manage logged history']);
        $plan = Subscription::forceCreate(['title' => 'แผนทดสอบ', 'enabled_logged_history' => 1]);
        $owner->forceFill(['subscription' => $plan->id])->save();
        $other = $this->makeOwner('เจ้าของ ข');
        foreach ([[$owner, '10.0.0.1'], [$other, '10.0.0.2']] as [$company, $ip]) {
            $row = LoggedHistory::forceCreate([
                'user_id' => $company->id, 'parent_id' => $company->id, 'ip' => $ip, 'date' => now(), 'type' => 'owner', 'details' => '{"city":"-","regionName":"-","country":"-","os":"-"}',
            ]);
        }

        $this->actingAs($owner)->get(route('logged.history'))->assertOk()->assertSee('10.0.0.1')->assertDontSee('10.0.0.2');
        $this->get("logged/{$row->id}/history/show")->assertNotFound();
    }
}
