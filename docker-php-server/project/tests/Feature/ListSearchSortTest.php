<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\ReserveMoney;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

/** TOR SYS-06: ตารางรายการหลักค้นหา/เรียงลำดับที่ฝั่งเซิร์ฟเวอร์ ไม่ใช่แค่กรองในหน้าปัจจุบัน */
class ListSearchSortTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;
    private string $tag;

    protected function setUp(): void
    {
        parent::setUp();

        // เครื่องติดตั้งจริงได้สิทธิ์จาก NewPermission() ผ่าน seeder จึงเพิ่มเฉพาะที่ใช้ในคลาสนี้
        $ownerRole = \Spatie\Permission\Models\Role::findByName('owner', 'web');
        foreach (['manage invoice', 'manage quotation', 'manage reserve money', 'delete quotation'] as $permissionName) {
            $ownerRole->givePermissionTo(
                \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web'])
            );
        }
        $this->app[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->owner = User::find(1);
        $this->tag = 'SYS06'.Str::random(8);
    }

    private function invoice(array $attributes = []): Invoice
    {
        return Invoice::forceCreate($attributes + [
            'parent_id' => $this->owner->id,
            'client_id' => $this->owner->id,
            'invoice_prefix_id' => random_int(500000, 599999),
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-31',
            'notes' => 'หมายเหตุทั่วไป',
        ]);
    }

    private function quotation(array $attributes = []): Quotation
    {
        return Quotation::create($attributes + [
            'parent_id' => $this->owner->id,
            'quotation_prefix_id' => 'QT-'.uniqid(),
            'client_id' => 0,
            'quotation_date' => now()->toDateString(),
            'customer_name' => 'ลูกค้าทั่วไป',
            'work_location' => 'ระยอง',
            'approval_status' => 'draft',
            'customer_status' => 'pending',
            'revision_no' => 1,
        ]);
    }

    public function test_invoice_list_searches_all_pages_not_just_current_page(): void
    {
        $match = $this->invoice(['notes' => 'งานประจำ '.$this->tag]);
        $other = $this->invoice(['notes' => 'อีกฉบับที่ไม่เกี่ยวกับคำค้น']);

        $items = $this->actingAs($this->owner)
            ->get(route('invoice.index', ['search' => $this->tag]))
            ->assertOk()
            ->viewData('Invoices')->items();

        $this->assertSame([$match->id], collect($items)->pluck('id')->all());
        $this->assertNotContains($other->id, collect($items)->pluck('id')->all());
    }

    public function test_invoice_list_sorts_by_allowed_column(): void
    {
        $low = $this->invoice(['invoice_prefix_id' => 500001]);
        $high = $this->invoice(['invoice_prefix_id' => 500002]);

        $asc = collect($this->actingAs($this->owner)
            ->get(route('invoice.index', ['sort' => 'invoice_prefix_id', 'dir' => 'asc']))
            ->assertOk()
            ->viewData('Invoices')->items())->pluck('id')->all();
        $desc = collect($this->actingAs($this->owner)
            ->get(route('invoice.index', ['sort' => 'invoice_prefix_id', 'dir' => 'desc']))
            ->assertOk()
            ->viewData('Invoices')->items())->pluck('id')->all();

        $this->assertSame([$low->id, $high->id], array_values(array_intersect($asc, [$low->id, $high->id])));
        $this->assertSame([$high->id, $low->id], array_values(array_intersect($desc, [$low->id, $high->id])));
    }

    public function test_quotation_list_sorts_by_customer_name(): void
    {
        $z = $this->quotation(['customer_name' => 'Zeta '.$this->tag]);
        $a = $this->quotation(['customer_name' => 'Alpha '.$this->tag]);

        // หน้านี้ค้นหาด้วย q เดิมอยู่แล้ว จึงตรวจว่า q คัดครบทั้งสองฉบับ และการเรียงใหม่เป็นไปตามคอลัมน์
        $asc = collect($this->actingAs($this->owner)
            ->get(route('quotation.index', ['q' => $this->tag, 'sort' => 'customer_name', 'dir' => 'asc']))
            ->assertOk()
            ->viewData('quotations')->items())->pluck('id')->all();
        $desc = collect($this->actingAs($this->owner)
            ->get(route('quotation.index', ['q' => $this->tag, 'sort' => 'customer_name', 'dir' => 'desc']))
            ->assertOk()
            ->viewData('quotations')->items())->pluck('id')->all();

        $this->assertContains($z->id, $asc);
        $this->assertContains($a->id, $asc);
        $this->assertSame([$a->id, $z->id], array_values(array_intersect($asc, [$a->id, $z->id])));
        $this->assertSame([$z->id, $a->id], array_values(array_intersect($desc, [$a->id, $z->id])));
    }

    public function test_quotation_list_rejects_unknown_sort_column(): void
    {
        $this->quotation();

        // คอลัมน์ที่ไม่อยู่ในรายการอนุญาตต้องไม่ทำให้หน้าพัง หรือถูกส่งลง SQL
        $this->actingAs($this->owner)
            ->get(route('quotation.index', ['sort' => 'password', 'dir' => 'asc']))
            ->assertOk();
    }

    public function test_reserve_money_list_searches_requester_across_pages(): void
    {
        $match = ReserveMoney::forceCreate([
            'parent_id' => $this->owner->id, 'created_by' => $this->owner->id,
            'type' => 'general', 'requester_name' => 'สมชาย '.$this->tag,
            'reserve_date' => '2026-12-10', 'transfer_account' => 'ธนาคารทดสอบ',
            'account_number' => '1234567890', 'status' => 'pending',
        ]);
        $other = ReserveMoney::forceCreate([
            'parent_id' => $this->owner->id, 'created_by' => $this->owner->id,
            'type' => 'general', 'requester_name' => 'สมหญิง คนละชื่อกับคำค้น',
            'reserve_date' => '2026-12-11', 'transfer_account' => 'ธนาคารทดสอบ',
            'account_number' => '0987654321', 'status' => 'pending',
        ]);

        $items = collect($this->actingAs($this->owner)
            ->get(route('reserve-money.index', ['search' => $this->tag]))
            ->assertOk()
            ->viewData('records')->items());

        $this->assertSame([$match->id], $items->pluck('id')->all());
        $this->assertNotContains($other->id, $items->pluck('id')->all());
    }

    public function test_void_manage_list_searches_cancelled_records(): void
    {
        $cancelled = $this->quotation(['customer_name' => 'บริษัท ยกเลิก '.$this->tag.' จำกัด']);
        $this->quotation(['customer_name' => 'อีกใบที่ไม่ตรงคำค้น']);
        $cancelled->delete();

        $items = collect($this->actingAs($this->owner)
            ->get(route('void-manage.index', ['module' => 'quotation', 'search' => $this->tag]))
            ->assertOk()
            ->viewData('records')->items());

        $this->assertSame([$cancelled->id], $items->pluck('id')->all());
    }
}
