<?php

namespace Tests\Feature;

use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** DSH-09, 11, 12, 14: แดชบอร์ดจัดซื้อ และการตั้งค่า widget ต่อคนต่อบทบาท */
class DashboardWidgetTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    private const LIST_TITLE = 'ใบขอกำลังพลล่าสุด';
    private const CARD = 'ใบขอกำลังพลรอดำเนินการ';

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->makeOwner('เจ้าของ ก');
    }

    private function hr(string $name): User
    {
        return $this->makeAccount($name, 'HR', (int) $this->owner->id);
    }

    private function dashboard(User $user): string
    {
        return $this->actingAs($user->fresh())->get(route('dashboard'))->assertOk()->getContent();
    }

    /** @param list<string> $sections */
    private function saveSections(User $user, array $sections): void
    {
        $this->actingAs($user)->postJson(route('dashboard.widgets.save'), ['mode' => 'hr', 'sections' => $sections])
            ->assertOk()->assertJson(['ok' => true, 'sections' => $sections]);
    }

    public function test_hr_can_hide_a_section_without_changing_a_colleague(): void
    {
        $first = $this->hr('คนแรก');
        $second = $this->hr('คนที่สอง');
        $this->assertStringContainsString(self::LIST_TITLE, $this->dashboard($first));

        $this->saveSections($first, ['header', 'cards']);

        $html = $this->dashboard($first);
        $this->assertStringNotContainsString(self::LIST_TITLE, $html);
        $this->assertStringContainsString(self::CARD, $html);
        $this->assertStringContainsString(self::LIST_TITLE, $this->dashboard($second));
    }

    public function test_hr_can_reorder_sections(): void
    {
        $user = $this->hr('คนแรก');
        $html = $this->dashboard($user);
        $this->assertLessThan(strpos($html, self::LIST_TITLE), strpos($html, self::CARD));

        $this->saveSections($user, ['header', 'list', 'cards']);

        $html = $this->dashboard($user);
        $this->assertLessThan(strpos($html, self::CARD), strpos($html, self::LIST_TITLE));
    }

    /** ปุ่มตั้งค่าอยู่ในส่วนหัว ซ่อนส่วนหัวแล้วต้องยังเปิดกลับมาได้ */
    public function test_settings_button_stays_when_the_header_is_hidden(): void
    {
        $user = $this->hr('คนแรก');
        $this->saveSections($user, ['cards', 'list']);

        $this->assertSame(1, substr_count($this->dashboard($user), 'data-bs-target="#dashboard-widget-modal"'));
    }

    /** @param list<string> $permissions */
    private function buyer(array $permissions): User
    {
        $user = $this->makeAccount('จัดซื้อ', 'staff', (int) $this->owner->id);
        $this->allow($user, $permissions);

        return $user;
    }

    /** @return array<string, string> */
    private function cards(string $html): array
    {
        preg_match_all('#<a href="([^"]+)" class="text-decoration-none d-block">.*?<p class="mb-1 text-muted"[^>]*>([^<]+)</p>\s*<h4[^>]*>(\d+)</h4>#s', $html, $m, PREG_SET_ORDER);

        return array_column(array_map(fn ($x) => [trim($x[2]), $x[3]], $m), 1, 0);
    }

    private function seedPurchases(): void
    {
        $other = $this->makeOwner('เจ้าของ ข');
        foreach ([[$this->owner, 'draft', 2], [$this->owner, 'pending', 1], [$this->owner, 'cancelled', 1], [$other, 'draft', 1]] as [$company, $status, $count]) {
            for ($i = 0; $i < $count; $i++) {
                PurchaseRequest::forceCreate(['document_no' => uniqid('PR-'), 'reference_no' => uniqid('R-'), 'department' => 'คลัง', 'requester_id' => $company->id,
                    'requester_name' => 'ผู้ขอซื้อ ' . $company->name, 'request_date' => '2026-12-01', 'status' => $status, 'parent_id' => $company->id, 'created_by' => $company->id]);
            }
        }
        foreach (['draft', 'pending_executive_approval', 'pending_executive_approval', 'closed'] as $status) {
            PurchaseOrder::forceCreate(['document_no' => uniqid('PO-'), 'reference_no' => uniqid('R-'), 'to' => 'ร้านค้าทดสอบ', 'order_date' => '2026-12-01',
                'status' => $status, 'parent_id' => $this->owner->id, 'created_by' => $this->owner->id]);
        }
    }

    public function test_procurement_sees_purchase_cards_and_documents(): void
    {
        $this->seedPurchases();
        $user = $this->buyer(['manage purchase request', 'manage purchase order']);
        $html = $this->dashboard($user);

        $this->assertSame([
            'ใบขอซื้อแบบร่าง' => '2', 'ใบขอซื้อรออนุมัติ' => '1', 'ใบขอซื้ออนุมัติแล้ว' => '0',
            'ใบสั่งซื้อแบบร่าง' => '1', 'ใบสั่งซื้อรออนุมัติ' => '0', 'ใบสั่งซื้อรอผู้บริหารอนุมัติ' => '2', 'ใบสั่งซื้อรอส่งผู้ขาย' => '0', 'ใบสั่งซื้อส่งแล้ว' => '0',
        ], $this->cards($html));
        $this->assertStringNotContainsString('เจ้าของ ข', $html);

        preg_match_all('#href="([^"]*/purchase-(?:request|order)/eyJ[^"]+)"#', $html, $links);
        $this->assertCount(6, $links[1]);
        foreach ([$links[1][0], $links[1][5]] as $link) {
            $this->get(html_entity_decode($link))->assertOk();
        }
    }

    public function test_many_requests_do_not_push_orders_off_the_list(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->seedPurchases();
        }
        PurchaseRequest::query()->where('parent_id', $this->owner->id)->update(['updated_at' => now()->addMinute()]);
        $html = $this->dashboard($this->buyer(['manage purchase request', 'manage purchase order']));

        $this->assertSame(5, preg_match_all('#/purchase-request/eyJ#', $html));
        $this->assertSame(3, preg_match_all('#/purchase-order/eyJ#', $html));
    }

    public function test_procurement_sees_only_documents_the_user_may_open(): void
    {
        $this->seedPurchases();
        $html = $this->dashboard($this->buyer(['manage purchase order']));

        $this->assertArrayHasKey('ใบสั่งซื้อแบบร่าง', $this->cards($html));
        $this->assertArrayNotHasKey('ใบขอซื้อแบบร่าง', $this->cards($html));
        $this->assertStringNotContainsString('/purchase-request', $html);
    }
}
