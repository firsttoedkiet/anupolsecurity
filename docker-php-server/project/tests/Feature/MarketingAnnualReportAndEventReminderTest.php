<?php

namespace Tests\Feature;

use App\Models\UserNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\BuildsMarketingDocuments;
use Tests\TestCase;

/** ข้อ #20: รายงานประจำปีและการเตือนก่อนช่วงจัดงาน */
class MarketingAnnualReportAndEventReminderTest extends TestCase
{
    use BuildsMarketingDocuments, DatabaseTransactions;

    private function seedYear(): void
    {
        $signed = $this->quotation(100000, ['quotation_date' => '2025-03-10', 'approval_status' => 'approved', 'event_start_date' => '2025-04-01', 'event_end_date' => '2025-04-03', 'is_annual_event' => true]);
        $this->contractFor($signed, ['customer_sign_status' => 'signed']);
        $this->quotation(50000, ['quotation_date' => '2025-03-20', 'customer_status' => 'accepted']);
        $this->quotation(20000, ['quotation_date' => '2025-07-01', 'customer_status' => 'rejected', 'customer_rejection_reason' => 'ราคาสูงกว่าคู่แข่ง', 'customer_name' => '=1+1']);
        $this->quotation(10000, ['quotation_date' => '2025-07-02']);
        $this->quotation(99999, ['quotation_date' => '2024-07-02', 'customer_status' => 'accepted']);
        $this->quotation(10000, ['quotation_date' => '2025-08-02', 'customer_status' => 'accepted'])->void('ยกเลิก', $this->owner->id);
    }

    public function test_report_counts_won_and_lost(): void
    {
        $this->seedYear();
        $this->actingAs($this->person('Marketing', ['manage marketing dashboard', 'manage quotation']));
        $response = $this->get(route('marketing.reports.annual-summary', ['year' => 2025]))->assertOk()->assertSee('66.7%')->assertSee('ราคาสูงกว่าคู่แข่ง')->assertSee('01/04/2568 – 03/04/2568');
        $total = $response->viewData('monthly')->last();
        $this->assertSame([4, 2, 1, 1, 66.7, 160500.0, 21400.0], array_values(array_diff_key($total, ['label' => 0])));
        $this->assertSame(2, $response->viewData('monthly')[2]['won']);

        // ใช้ปี พ.ศ. ได้ผลเดียวกัน และตัวกรองทำงาน
        $count = fn (array $query) => $this->get(route('marketing.reports.annual-summary', $query))->assertOk()->viewData('rows')->count();
        $this->assertSame([4, 1, 2, 1], [$count(['year' => 2568]), $count(['year' => 2025, 'outcome' => 'lost']), $count(['year' => 2025, 'quote_month' => 7]), $count(['year' => 2025, 'annual_only' => 1])]);
        $this->actingAs($this->person('Resource'))->get(route('marketing.reports.annual-summary'))->assertForbidden();
    }

    public function test_excel_has_two_readable_sheets(): void
    {
        $this->seedYear();
        $response = $this->actingAs($this->person('Marketing', ['manage marketing dashboard', 'manage quotation']))
            ->get(route('marketing.reports.annual-summary.export-excel', ['year' => 2025]))->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $path = tempnam(sys_get_temp_dir(), 'w3');
        file_put_contents($path, $response->getContent());
        $book = IOFactory::load($path);
        unlink($path);
        $this->assertSame(['สรุปรายเดือน', 'รายละเอียดลูกค้า'], $book->getSheetNames());
        $monthly = $book->getSheet(0);
        $this->assertEquals(['รวมทั้งปี', 4, 2, 1, 1, 66.7, 160500, 21400], $monthly->rangeToArray('A14:H14', null, true, false)[0]);
        $this->assertSame('160,500.00', $monthly->getCell('G14')->getFormattedValue());
        $this->assertSame("'=1+1", $book->getSheet(1)->getCell('C4')->getValue());
        $this->assertCount(5, $book->getSheet(1)->toArray());
    }

    public function test_event_reminder_is_sent_once_per_round(): void
    {
        $mk = $this->person('Marketing');
        $send = function (string $day, $quotation) {
            Carbon::setTestNow($day . ' 08:00:00');
            $this->artisan('marketing:send-followup-alerts')->assertExitCode(0);
            $count = UserNotification::where('type', 'marketing_annual_event_reminder')->where('related_id', $quotation->id)->count();
            Carbon::setTestNow();

            return $count;
        };
        $quotation = $this->quotation(50000, ['event_start_date' => '2026-01-10', 'event_end_date' => '2026-01-12', 'customer_status' => 'rejected']);
        $quotation->forceFill(['created_by' => $mk->id])->save();
        $this->assertSame(0, $send('2026-12-10', $quotation));
        $this->assertSame(1, $send('2026-12-11', $quotation));
        // ช่วงเตือนคร่อมปีใหม่ยังเป็นรอบเดียวกัน
        $this->assertSame(1, $send('2026-12-11', $quotation));
        $this->assertSame(1, $send('2027-01-05', $quotation));
        $this->assertSame(2, $send('2027-12-20', $quotation));
        $first = UserNotification::where('type', 'marketing_annual_event_reminder')->where('related_id', $quotation->id)->orderBy('id')->first();
        $this->assertSame((int) $mk->id, (int) $first->user_id);
        $this->assertStringContainsString('ช่วงจัดงานเดิม 10/01/2569 – 12/01/2569 (ผลปีก่อน: ไม่สำเร็จ) | ครบกำหนดอีก 30 วัน', $first->body);
    }

    public function test_leap_day_event_uses_the_last_day_of_february(): void
    {
        $quotation = $this->quotation(1, ['event_start_date' => '2024-02-29']);
        $next = fn (string $from) => $quotation->nextEventAnniversary(Carbon::parse($from))->toDateString();
        $this->assertSame(['2025-02-28', '2026-02-28', '2028-02-29'], [$next('2024-05-01'), $next('2025-03-01'), $next('2028-01-01')]);
    }
}
