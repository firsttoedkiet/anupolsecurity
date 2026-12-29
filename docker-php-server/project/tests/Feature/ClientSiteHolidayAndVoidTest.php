<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** SET-15: ปิดหน้างานในวันหยุดตอนแก้ข้อมูลลูกค้า และ VOID-05: ยกเลิกลูกค้าพร้อมเหตุผล */
class ClientSiteHolidayAndVoidTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    private User $owner;
    private User $client;
    private ClientLocation $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->makeOwner('เจ้าของ', ['manage client', 'create client', 'edit client', 'delete client']);
        $this->client = $this->makeClient($this->owner, 'ลูกค้า');
        $this->site = ClientLocation::where('client_id', Client::where('user_id', $this->client->id)->value('id'))->sole();
    }

    /** @param array<string, mixed> $sites */
    private function updateClient(array $sites): void
    {
        $this->actingAs($this->owner)->put(route('client.update', encrypt($this->client->id)), $sites + [
            'name' => 'ลูกค้า', 'phone_number' => '0800000000', 'address' => 'กรุงเทพฯ',
            'contract_start_date' => '2026-01-01', 'contract_end_date' => '2026-12-31',
        ])->assertSessionMissing('error');
    }

    public function test_site_holiday_choice_is_saved_for_existing_and_new_sites(): void
    {
        $this->updateClient([
            'id' => [$this->site->id], 'site_name' => ['เดิม', 'ใหม่เปิด', 'ใหม่ปิด'],
            'site_instruction' => ['', '', ''], 'open_holiday' => ['0', '1', '0'],
        ]);

        $saved = ClientLocation::where('client_id', $this->site->client_id)->pluck('open_on_public_holidays', 'site_name')->map(fn ($v) => (bool) $v);
        $this->assertSame(['เดิม' => false, 'ใหม่เปิด' => true, 'ใหม่ปิด' => false], $saved->all());

        // กลับมาเปิดได้
        $this->updateClient(['id' => [$this->site->id], 'site_name' => ['เดิม'], 'site_instruction' => [''], 'open_holiday' => ['1']]);
        $this->assertTrue((bool) $this->site->fresh()->open_on_public_holidays);
    }

    public function test_missing_choice_keeps_the_saved_value(): void
    {
        $this->site->forceFill(['open_on_public_holidays' => 0])->save();
        $this->updateClient(['id' => [$this->site->id], 'site_name' => ['เดิม'], 'site_instruction' => ['']]);

        $this->assertFalse((bool) $this->site->fresh()->open_on_public_holidays);
    }

    public function test_client_list_asks_for_a_reason_and_void_records_it(): void
    {
        $html = $this->actingAs($this->owner)->get(route('client.index', ['tab' => 'current']))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<form[^>]*/client/[^>]*class="js-void-form"#', $html);

        $detail = Client::where('user_id', $this->client->id)->sole();
        $this->delete(route('client.destroy', encrypt($this->client->id)))->assertSessionHas('error');
        $this->assertFalse($detail->fresh()->isVoided());

        $this->delete(route('client.destroy', encrypt($this->client->id)), ['reason' => 'เลิกจ้าง'])->assertSessionHas('success');
        $voided = Client::withTrashed()->find($detail->id);
        $this->assertTrue($voided->isVoided());
        $this->assertSame('เลิกจ้าง', $voided->voidHistories()->first()->reason);
        $this->assertSame(0, (int) $this->client->fresh()->is_active);
    }
}
