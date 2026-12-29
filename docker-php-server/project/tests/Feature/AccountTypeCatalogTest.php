<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\GeneralSetting;
use App\Models\User;
use App\Support\AccountTypeCatalog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** TOR SYS-17: "ประเภทบัญชี" เป็นรายการกลางที่เพิ่ม/แก้จากหน้าจอได้ และทุกฟอร์มใช้ค่าใหม่ทันที */
class AccountTypeCatalogTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $ownerRole = \Spatie\Permission\Models\Role::findByName('owner', 'web');
        foreach (['manage general settings page', 'create expense', 'edit expense'] as $permissionName) {
            $ownerRole->givePermissionTo(
                \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web'])
            );
        }
        $this->app[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $this->owner = User::find(1);
    }

    private function saveRows(array $rows): void
    {
        $this->actingAs($this->owner)
            ->post(route('general-settings.store'), ['account_types_rows' => $rows])
            ->assertRedirect();
        $this->app[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function test_defaults_apply_when_nothing_saved(): void
    {
        GeneralSetting::query()->where('parent_id', $this->owner->id)->update(['account_types' => null]);

        $options = AccountTypeCatalog::options((int) $this->owner->id);
        $this->assertSame(['salary', 'material', 'utility', 'transport', 'other'], array_keys($options));
        $this->assertSame('ค่าจ้าง/เงินเดือน', $options['salary']);
    }

    public function test_admin_can_replace_catalog_from_screen_and_forms_follow(): void
    {
        $this->saveRows([
            ['value' => 'fuel', 'label' => 'ค่าน้ำมันรถ'],
            ['value' => 'uniform', 'label' => 'ชุดยูนิฟอร์ม'],
            ['value' => 'BAD VALUE!', 'label' => 'ต้องถูกข้าม'],
        ]);

        $options = AccountTypeCatalog::options((int) $this->owner->id);
        $this->assertSame(['fuel' => 'ค่าน้ำมันรถ', 'uniform' => 'ชุดยูนิฟอร์ม'], $options);

        // ค่าใหม่มีผลกับทันที — value เดิม (salary) ไม่อยู่ในรายการแล้ว
        $this->assertFalse(AccountTypeCatalog::isValid('salary', (int) $this->owner->id));
        $this->assertTrue(AccountTypeCatalog::isValid('fuel', (int) $this->owner->id));
    }

    public function test_expense_form_saves_only_catalog_values(): void
    {
        $this->saveRows([['value' => 'fuel', 'label' => 'ค่าน้ำมันรถ']]);

        $ok = $this->actingAs($this->owner)->post(route('expense.store'), [
            'title' => 'เติมน้ำมันรถกระบะ',
            'date' => '2026-12-20',
            'amount' => '1500',
            'account_type' => 'fuel',
        ])->assertRedirect(route('expense.index'));

        $expense = Expense::query()->where('title', 'เติมน้ำมันรถกระบะ')->latest('id')->firstOrFail();
        $this->assertSame('fuel', $expense->account_type);

        // ค่าที่ไม่อยู่ใน catalog ของบริษัทต้องถูกปฏิเสธ
        $this->actingAs($this->owner)->post(route('expense.store'), [
            'title' => 'รายการแปลก',
            'date' => '2026-12-20',
            'amount' => '100',
            'account_type' => 'salary',
        ])->assertSessionHas('error');
        $this->assertDatabaseMissing('expenses', ['title' => 'รายการแปลก']);
    }

    public function test_old_label_survives_when_value_removed_later(): void
    {
        $this->saveRows([['value' => 'fuel', 'label' => 'ค่าน้ำมันรถ']]);
        $expense = Expense::forceCreate([
            'parent_id' => $this->owner->id, 'title' => 'น้ำมัน', 'date' => '2026-12-01',
            'amount' => 100, 'account_type' => 'fuel', 'approval_status' => 'approved',
        ]);

        // ผู้ดูแลลบรายการออก — ของเก่าต้องยังแสดงได้ ไม่พัง
        $this->saveRows([['value' => 'uniform', 'label' => 'ชุดยูนิฟอร์ม']]);
        $this->assertSame('fuel', AccountTypeCatalog::label($expense->account_type, (int) $this->owner->id));
        $this->assertSame('-', AccountTypeCatalog::label(null, (int) $this->owner->id));
    }

    public function test_clearing_all_rows_restores_defaults(): void
    {
        $this->saveRows([['value' => 'fuel', 'label' => 'ค่าน้ำมันรถ']]);
        $this->saveRows([]);

        $stored = GeneralSetting::query()->where('parent_id', $this->owner->id)->value('account_types');
        $this->assertNull($stored);
        $this->assertArrayHasKey('salary', AccountTypeCatalog::options((int) $this->owner->id));
    }

    public function test_expense_of_other_tenant_is_not_editable(): void
    {
        $foreign = Expense::forceCreate([
            'parent_id' => $this->owner->id + 4242, 'title' => 'ของบริษัทอื่น', 'date' => '2026-12-01',
            'amount' => 100, 'approval_status' => 'approved',
        ]);

        $this->actingAs($this->owner)
            ->get(route('expense.edit', encrypt($foreign->id)))
            ->assertNotFound();

        $this->actingAs($this->owner)
            ->put(route('expense.update', encrypt($foreign->id)), [
                'title' => 'แก้ข้ามบริษัท', 'date' => '2026-12-02', 'amount' => 1,
            ])
            ->assertNotFound();
        $this->assertDatabaseHas('expenses', ['id' => $foreign->id, 'title' => 'ของบริษัทอื่น']);
    }

    public function test_json_column_cannot_be_set_directly_from_the_form(): void
    {
        $this->actingAs($this->owner)
            ->post(route('general-settings.store'), ['account_types' => '[{"value":"hacked","label":"แฮ็ก"}]'])
            ->assertRedirect();

        $stored = GeneralSetting::query()->where('parent_id', $this->owner->id)->value('account_types');
        $this->assertNotSame('[{"value":"hacked","label":"แฮ็ก"}]', $stored);
    }
}
