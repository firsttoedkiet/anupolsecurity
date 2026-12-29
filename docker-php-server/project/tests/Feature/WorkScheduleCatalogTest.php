<?php

namespace Tests\Feature;

use App\Models\GeneralSetting;
use App\Models\User;
use App\Support\WorkScheduleCatalog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** TOR SYS-17: วัน/เวลาทำงานของใบเสนอราคา-สัญญาจ้าง แก้จากรายการกลางได้ */
class WorkScheduleCatalogTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $ownerRole = \Spatie\Permission\Models\Role::findByName('owner', 'web');
        $ownerRole->givePermissionTo(
            \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'manage general settings page', 'guard_name' => 'web'])
        );
        $this->app[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $this->owner = User::find(1);
    }

    private function saveLists(array $days, array $hours): void
    {
        $this->actingAs($this->owner)
            ->post(route('general-settings.store'), [
                'work_days_rows' => $days,
                'work_hours_rows' => $hours,
            ])
            ->assertRedirect();
    }

    public function test_defaults_apply_when_nothing_saved(): void
    {
        GeneralSetting::query()->where('parent_id', $this->owner->id)->update(['work_days' => null, 'work_hours' => null]);

        $opts = quotationWorkingDayOptions();
        $this->assertSame(WorkScheduleCatalog::DEFAULT_DAYS, array_slice(array_keys($opts), 0, 3));
        $this->assertArrayHasKey('__other__', $opts);
        $this->assertSame('07.00-19.00 น.', array_keys(quotationWorkingHoursOptions())[0]);
    }

    public function test_admin_list_drives_the_form_options(): void
    {
        $this->saveLists(
            ['จันทร์-เสาร์ (กะหมุนเวียน)', '  ', 'จันทร์-เสาร์ (กะหมุนเวียน)', str_repeat('ย', 70)],
            ['06.00-18.00']
        );

        $days = WorkScheduleCatalog::days((int) $this->owner->id);
        $this->assertSame(['จันทร์-เสาร์ (กะหมุนเวียน)'], $days); // เว้นว่าง/ซ้ำ/ยาวเกิน ถูกทิ้ง
        $this->assertSame(['06.00-18.00'], WorkScheduleCatalog::hours((int) $this->owner->id));

        $opts = quotationWorkingDayOptions();
        $this->assertSame(['จันทร์-เสาร์ (กะหมุนเวียน)', '__other__'], array_keys($opts));
    }

    public function test_clearing_all_restores_defaults(): void
    {
        $this->saveLists(['หนึ่ง'], ['สอง']);
        $this->saveLists([], []);

        $this->assertNull(GeneralSetting::query()->where('parent_id', $this->owner->id)->value('work_days'));
        $this->assertSame(WorkScheduleCatalog::DEFAULT_DAYS, WorkScheduleCatalog::days((int) $this->owner->id));
    }

    public function test_broken_json_falls_back_to_defaults(): void
    {
        GeneralSetting::query()->where('parent_id', $this->owner->id)->update(['work_hours' => '{ไม่ใช่ json']);

        $this->assertSame(WorkScheduleCatalog::DEFAULT_HOURS, WorkScheduleCatalog::hours((int) $this->owner->id));
    }

    public function test_json_columns_cannot_be_set_directly_from_the_form(): void
    {
        $this->actingAs($this->owner)
            ->post(route('general-settings.store'), ['work_days' => '["แฮ็ก"]', 'work_hours' => '["แฮ็ก"]'])
            ->assertRedirect();

        $this->assertNotSame('["แฮ็ก"]', GeneralSetting::query()->where('parent_id', $this->owner->id)->value('work_days'));
        $this->assertNotSame('["แฮ็ก"]', GeneralSetting::query()->where('parent_id', $this->owner->id)->value('work_hours'));
    }

    public function test_list_is_capped_at_fifteen_items(): void
    {
        $many = array_map(fn ($i) => 'ตัวเลือก ' . $i, range(1, 25));
        $this->saveLists($many, $many);

        $this->assertCount(15, WorkScheduleCatalog::days((int) $this->owner->id));
        $this->assertCount(15, WorkScheduleCatalog::hours((int) $this->owner->id));
    }
}
