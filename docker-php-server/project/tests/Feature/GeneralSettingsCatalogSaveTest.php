<?php

namespace Tests\Feature;

use App\Models\GeneralSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * หน้าตั้งค่าทั่วไป: ลบทุกแถวต้องถูกบันทึกจริง และแถวที่ถูกตัดออกต้องแจ้งผู้ใช้
 */
class GeneralSettingsCatalogSaveTest extends TestCase
{
    use DatabaseTransactions;

    /** ชื่อฟิลด์ในฟอร์ม => คอลัมน์ */
    private const CATALOGS = [
        'holidays_rows' => 'holidays',
        'leave_types_rows' => 'leave_types',
        'document_types_rows' => 'document_types',
        'banks_rows' => 'banks',
        'account_types_rows' => 'account_types',
        'payment_methods_rows' => 'payment_methods',
        'work_days_rows' => 'work_days',
        'work_hours_rows' => 'work_hours',
        'place_types_rows' => 'place_types',
        'lead_channels_rows' => 'lead_channels',
    ];

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::forceCreate([
            'name' => 'Settings owner',
            'email' => uniqid('settings-') . '@example.test',
            'password' => '!',
            'type' => 'owner',
            'lang' => 'thai',
            'parent_id' => 0,
            'is_active' => 1,
            'email_verified_at' => now(),
        ]);
        $this->owner->givePermissionTo(
            Permission::firstOrCreate(['name' => 'manage general settings page', 'guard_name' => 'web'])
        );
    }

    private function save(array $data)
    {
        return $this->actingAs($this->owner)->post(route('general-settings.store'), $data)
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    private function column(string $name): ?string
    {
        return GeneralSetting::query()->where('parent_id', $this->owner->id)->value($name);
    }

    public function test_form_sends_an_empty_marker_before_the_rows_of_every_catalog(): void
    {
        $html = $this->actingAs($this->owner)->get(route('general-settings.index'))->assertOk()->getContent();

        foreach (array_keys(self::CATALOGS) as $field) {
            $marker = strpos($html, '<input type="hidden" name="' . $field . '" value="">');
            $this->assertNotFalse($marker, $field);
            $firstRow = strpos($html, 'name="' . $field . '[');
            if ($firstRow !== false) {
                $this->assertLessThan($firstRow, $marker, $field);
            }
        }
    }

    public function test_rows_override_the_marker_when_php_parses_the_form(): void
    {
        parse_str('holidays_rows=&holidays_rows[0][date]=2027-01-01&holidays_rows[0][name]=A&banks_rows=&banks_rows[]=B', $parsed);

        $this->assertSame([['date' => '2027-01-01', 'name' => 'A']], $parsed['holidays_rows']);
        $this->assertSame(['B'], $parsed['banks_rows']);
    }

    public function test_deleting_every_row_clears_the_saved_value(): void
    {
        GeneralSetting::query()->updateOrCreate(
            ['parent_id' => $this->owner->id],
            array_fill_keys(array_values(self::CATALOGS), '["old"]')
        );

        $this->save(array_fill_keys(array_keys(self::CATALOGS), ''))->assertSessionMissing('error');

        foreach (self::CATALOGS as $column) {
            $this->assertNull($this->column($column), $column);
        }
    }

    public function test_fields_missing_from_the_request_keep_their_value(): void
    {
        $this->save(['banks_rows' => ['ธนาคารทดสอบ']]);
        $this->save(['leave_types_rows' => '']);

        $this->assertStringContainsString('ธนาคารทดสอบ', (string) $this->column('banks'));
    }

    public function test_dropped_code_rows_are_reported_for_every_code_catalog(): void
    {
        $labels = [
            'leave_types_rows' => 'ประเภทการลา',
            'document_types_rows' => 'ประเภทเอกสาร',
            'account_types_rows' => 'ประเภทบัญชี',
            'payment_methods_rows' => 'วิธีชำระเงิน',
            'lead_channels_rows' => 'แหล่งที่มาของลูกค้า',
        ];
        foreach ($labels as $field => $label) {
            $this->save([$field => [
                ['value' => 'valid', 'label' => 'ใช้ได้'],
                ['value' => 'รหัสไทย', 'label' => 'รหัสผิด'],
                ['value' => 'nolabel', 'label' => ''],
                ['value' => '', 'label' => ''],
            ]]);
            $this->assertStringContainsString($label . ' 2 รายการ', (string) session('error'), $field);
            $this->assertStringContainsString('valid', (string) $this->column(self::CATALOGS[$field]));
        }
    }

    public function test_dropped_text_rows_are_reported_for_every_text_catalog(): void
    {
        $labels = [
            'banks_rows' => 'ธนาคาร',
            'work_days_rows' => 'วันทำงาน',
            'work_hours_rows' => 'เวลาทำงาน',
            'place_types_rows' => 'ประเภทสถานที่สำรวจ',
        ];
        foreach ($labels as $field => $label) {
            $this->save([$field => ['ใช้ได้', 'ใช้ได้', str_repeat('ก', 90), '  ']]);
            $this->assertStringContainsString($label . ' 2 รายการ', (string) session('error'), $field);
        }
    }

    public function test_rows_over_the_limit_are_reported(): void
    {
        $rows = array_map(fn ($i) => ['value' => 'type' . $i, 'label' => 'ลา ' . $i], range(1, 12));
        $this->save(['leave_types_rows' => $rows]);

        $this->assertStringContainsString('ประเภทการลา 2 รายการ', (string) session('error'));
    }

    public function test_holiday_and_catalog_problems_are_reported_together(): void
    {
        $this->save([
            'holidays_rows' => [['date' => '2027-01-01', 'name' => '']],
            'banks_rows' => ['ก', 'ก'],
        ]);

        $this->assertStringContainsString('มีวันหยุดที่ไม่ถูกบันทึก', (string) session('error'));
        $this->assertStringContainsString('ธนาคาร 1 รายการ', (string) session('error'));
    }

    public function test_valid_rows_save_without_a_warning(): void
    {
        $this->save([
            // เอกสาร: ระบบเติม other เอง ต้องไม่ทำให้นับผิด
            'document_types_rows' => [['value' => 'memo', 'label' => 'บันทึก'], ['value' => '', 'label' => '']],
            'banks_rows' => ['ธนาคารทดสอบ', ''],
        ])->assertSessionMissing('error');
    }
}
