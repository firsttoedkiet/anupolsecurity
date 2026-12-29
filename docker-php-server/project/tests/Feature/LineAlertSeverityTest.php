<?php

namespace Tests\Feature;

use App\Models\GeneralSetting;
use App\Models\LineMessageLog;
use App\Models\User;
use App\Services\LineMessagingService;
use App\Support\LineAlertLevels;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/** TOR SYS-15: แจ้งเตือน LINE แยกตามระดับความสำคัญ ตั้งขั้นต่ำต่อประเภทงานได้ และบันทึกหลักฐานทุกครั้งที่ถูกหยุด */
class LineAlertSeverityTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::find(1);
        putenv('LINE_CHANNEL_ACCESS_TOKEN=test-token-not-real');
        putenv('LINE_CHANNEL_ACCESS_TOKEN_SECURITY_GUARD=test-token-not-real');
    }

    protected function tearDown(): void
    {
        putenv('LINE_CHANNEL_ACCESS_TOKEN');
        putenv('LINE_CHANNEL_ACCESS_TOKEN_SECURITY_GUARD');
        parent::tearDown();
    }

    private function setMinimums(array $levels): void
    {
        $row = GeneralSetting::query()->firstOrNew(['parent_id' => $this->owner->id]);
        $row->line_alert_levels = json_encode($levels, JSON_UNESCAPED_UNICODE);
        $row->save();
    }

    /**
     * @param array<int, object> $history
     */
    private function service(array &$history): LineMessagingService
    {
        $mock = new MockHandler([]);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));

        return new LineMessagingService(new Client(['handler' => $stack]));
    }

    public function test_alert_below_tenant_minimum_is_not_sent_but_logged(): void
    {
        $this->setMinimums(['day_off' => LineAlertLevels::HIGH]);
        $history = [];

        $this->actingAs($this->owner);
        $this->service($history)->multicast(['U1'], 'เตือนวันหยุด', null, 'day_off');

        $this->assertCount(0, $history, 'ข้อความต่ำกว่าขั้นต้องไม่ถูกส่งออกไป');
        $log = LineMessageLog::query()->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertTrue((bool) $log->blocked);
        $this->assertStringContainsString('day_off', (string) $log->source);
    }

    public function test_alert_at_or_above_minimum_is_still_sent(): void
    {
        $this->setMinimums(['day_off' => LineAlertLevels::HIGH]);
        $history = [];

        // incident ระดับสูง → ผ่านแม้ตั้งขั้นไว้สูง และ job_application ที่ยังใช้ขั้น default → ผ่าน
        $mock = new MockHandler([
            new \GuzzleHttp\Psr7\Response(200),
            new \GuzzleHttp\Psr7\Response(200),
        ]);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));
        $service = new LineMessagingService(new Client(['handler' => $stack]));

        $this->actingAs($this->owner);
        $service->multicast(['U1'], 'เหตุฉุกเฉิน', null, 'incident');
        $service->multicast(['U2'], 'ใบสมัครใหม่เมื่อขั้นเป็นค่าเริ่มต้น', null, 'job_application');

        $this->assertCount(2, $history);
        $this->assertSame(0, LineMessageLog::query()->where('blocked', true)->count());
    }

    public function test_message_without_category_is_never_filtered(): void
    {
        $this->setMinimums(['incident' => LineAlertLevels::HIGH, 'day_off' => LineAlertLevels::HIGH]);
        $history = [];

        $mock = new MockHandler([
            new \GuzzleHttp\Psr7\Response(200),
            new \GuzzleHttp\Psr7\Response(200),
        ]);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));
        $service = new LineMessagingService(new Client(['handler' => $stack]));

        $this->actingAs($this->owner);
        $service->pushForSecurityGuard('U1', 'ผลอนุมัติใบลาของคุณ');           // ข้อความส่วนตัว ไม่ติดหมวด
        $service->multicastForSecurityGuard(['U2'], 'มอบงาน กะใหม่');      // ไม่ติดหมวด = ส่งเสมอ

        $this->assertCount(2, $history);
    }

    public function test_settings_page_saves_minimum_levels(): void
    {
        $this->actingAs($this->owner)
            ->post(route('line-budget.alert-levels'), [
                'levels' => ['incident' => 3, 'shift_attendance' => 3, 'unknown_key' => 2],
            ])
            ->assertRedirect(route('line-budget.index'))
            ->assertSessionHas('success');

        $stored = json_decode((string) GeneralSetting::query()->where('parent_id', $this->owner->id)->value('line_alert_levels'), true);
        $this->assertSame(['incident' => 3, 'shift_attendance' => 3], $stored);

        $minimums = LineAlertLevels::minimums($this->owner->id);
        $this->assertSame(3, $minimums['shift_attendance']);
        // ข้อความมาสายระดับปานกลางจึงถูกหยุด ส่วนเหตุฉุกเฉินระดับสูงยังส่งได้
        $this->assertFalse(LineAlertLevels::allows('shift_attendance', $this->owner->id));
        $this->assertTrue(LineAlertLevels::allows('incident', $this->owner->id));
    }

    public function test_invalid_level_is_rejected(): void
    {
        $this->actingAs($this->owner)
            ->post(route('line-budget.alert-levels'), ['levels' => ['incident' => 99]])
            ->assertSessionHas('error');
    }

    public function test_normalize_input_clamps_and_drops_unknown(): void
    {
        $this->assertSame(
            ['incident' => 3, 'day_off' => 1],
            LineAlertLevels::normalizeInput(['incident' => 99, 'day_off' => 1, 'nope' => 2, 'x' => 'y'])
        );
    }

    public function test_settings_page_shows_alert_level_table(): void
    {
        $this->actingAs($this->owner)
            ->get(route('line-budget.index'))
            ->assertOk()
            ->assertSee('ระดับขั้นต่ำของการแจ้งเตือนต่อประเภทงาน', false);
    }
}
