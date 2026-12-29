<?php

namespace Tests\Feature;

use App\Models\LineBudget;
use App\Models\LineMessageLog;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\LineBudgetService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** LINE-05: โควตาใกล้เต็มต้องแจ้งเจ้าของบริษัทนั้น เดือนละครั้งต่อระดับ */
class LineBudgetAlertTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->makeOwner('เจ้าของ ก');
        $this->limit((int) $this->owner->id);
    }

    private function limit(int $parentId): void
    {
        LineBudget::query()->updateOrCreate(['parent_id' => $parentId], ['monthly_limit' => 10, 'warn_percent' => 80, 'is_active' => true, 'updated_by' => $this->owner->id]);
    }

    private function send(int $parentId, int $count): void
    {
        app(LineBudgetService::class)->record($parentId, LineMessageLog::CHANNEL_GUARD_BOT, 'test', $count, false);
    }

    /** @return list<string> */
    private function inbox(User $user): array
    {
        return array_values(array_filter(array_column(
            $this->actingAs($user)->getJson(route('marketing.notifications.index', ['limit' => 50]))->assertOk()->json('items'), 'type'
        ), fn ($type) => str_starts_with($type, 'line_budget')));
    }

    public function test_owner_is_warned_once_and_again_when_full(): void
    {
        $companyId = (int) $this->owner->id;
        $other = $this->makeOwner('เจ้าของ ข');
        $staff = $this->makeAccount('พนักงาน', 'staff', $companyId);

        $this->send($companyId, 7);
        $this->assertSame([], $this->inbox($this->owner));

        $this->send($companyId, 1);
        $this->send($companyId, 1);
        $this->assertSame(['line_budget_warn'], $this->inbox($this->owner));

        $this->send($companyId, 1);
        $this->assertEqualsCanonicalizing(['line_budget_warn', 'line_budget_exhausted'], $this->inbox($this->owner));
        $this->assertSame([], $this->inbox($other));
        $this->assertSame([], $this->inbox($staff));
    }

    public function test_co_owner_is_notified_and_the_alert_opens_the_budget_page(): void
    {
        $coOwner = $this->makeOwner('เจ้าของร่วม');
        $coOwner->forceFill(['tenant_root_user_id' => $this->owner->id])->save();

        $this->send((int) $this->owner->id, 8);

        $this->assertSame(['line_budget_warn'], $this->inbox($coOwner));
        $alert = UserNotification::query()->where('user_id', $this->owner->id)->where('type', 'line_budget_warn')->firstOrFail();
        $this->actingAs($this->owner)->get(route('marketing.notifications.open', $alert->id))->assertRedirect(route('line-budget.index'));
    }

    public function test_platform_quota_goes_to_the_platform_admin_only(): void
    {
        $admin = $this->makeAccount('ผู้ดูแลแพลตฟอร์ม', 'super admin', 0);
        LineMessageLog::query()->where('parent_id', 0)->delete();
        $this->limit(0);
        $this->send(0, 9);

        $this->assertSame([], $this->inbox($this->owner));
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $this->owner->id]);
    }
}
