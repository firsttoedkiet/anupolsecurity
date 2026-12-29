<?php

namespace Tests\Feature;

use App\Models\GeneralSetting;
use App\Models\User;
use App\Support\LeadChannelCatalog;
use App\Support\PlaceTypeCatalog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * TOR SYS-17.5: "ประเภทสถานที่" และ "แหล่งที่มาลูกค้า" เป็นรายการกลางที่ tenant แก้จากหน้าจอได้
 */
class PlaceTypeLeadChannelCatalogTest extends TestCase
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

    private function save(array $data): void
    {
        $this->actingAs($this->owner)
            ->post(route('general-settings.store'), $data)
            ->assertRedirect();
    }

    // ---------------------------------------------------------------- place types

    public function test_place_type_defaults_match_the_legacy_hardcoded_list(): void
    {
        GeneralSetting::query()->where('parent_id', $this->owner->id)->update(['place_types' => null]);

        $options = PlaceTypeCatalog::options((int) $this->owner->id);

        $this->assertSame(['หมู่บ้าน', 'อาคารสูง', 'โรงงาน', 'คอนโด,แมนชั่น', 'อื่นๆ'], array_keys($options));
        $this->assertSame(PlaceTypeCatalog::DEFAULTS, array_keys($options));
        $this->assertSame('หมู่บ้าน', $options['หมู่บ้าน']); // value = label
    }

    public function test_place_type_admin_list_drives_form_options_and_skips_garbage(): void
    {
        $this->save(['place_types_rows' => [
            'หมู่บ้าน',
            '   ',
            'หมู่บ้าน',
            str_repeat('ย', 70),
            'สำนักงาน',
        ]]);

        $options = PlaceTypeCatalog::options((int) $this->owner->id);

        // เว้นว่าง/ซ้ำ/ยาวเกินถูกทิ้ง และ "อื่นๆ" ถูกเติมท้ายให้เสมอ
        $this->assertSame(['หมู่บ้าน', 'สำนักงาน', 'อื่นๆ'], array_keys($options));
        $this->assertSame('อื่นๆ', $options['อื่นๆ']);
    }

    public function test_place_type_other_sentinel_is_always_available_even_if_removed(): void
    {
        $this->save(['place_types_rows' => ['โรงงาน']]);

        $options = PlaceTypeCatalog::options((int) $this->owner->id);

        $this->assertSame(['โรงงาน', 'อื่นๆ'], array_keys($options));
        $this->assertTrue(PlaceTypeCatalog::isValid('อื่นๆ', (int) $this->owner->id));
    }

    public function test_place_type_clearing_all_rows_restores_defaults(): void
    {
        $this->save(['place_types_rows' => ['สำนักงาน']]);
        $this->save(['place_types_rows' => []]);

        $stored = GeneralSetting::query()->where('parent_id', $this->owner->id)->value('place_types');
        $this->assertNull($stored);
        $this->assertSame(PlaceTypeCatalog::DEFAULTS, array_keys(PlaceTypeCatalog::options((int) $this->owner->id)));
    }

    public function test_place_type_form_partial_renders_catalog_entries(): void
    {
        $this->save(['place_types_rows' => ['หมู่บ้าน', 'สำนักงาน']]);

        $html = view('website-quote-requests.partials._form', ['quoteRequest' => null])->render();

        $this->assertStringContainsString('สำนักงาน', $html);
        $this->assertStringContainsString('อื่นๆ', $html);
        $this->assertStringContainsString('name="place_type"', $html);
    }

    public function test_place_type_json_column_cannot_be_set_directly(): void
    {
        $this->actingAs($this->owner)
            ->post(route('general-settings.store'), ['place_types' => '["แฮ็ก"]'])
            ->assertRedirect();

        $stored = GeneralSetting::query()->where('parent_id', $this->owner->id)->value('place_types');
        $this->assertNotSame('["แฮ็ก"]', $stored);
    }

    // ---------------------------------------------------------------- lead channels

    public function test_lead_channel_defaults_match_the_legacy_thai_labels(): void
    {
        GeneralSetting::query()->where('parent_id', $this->owner->id)->update(['lead_channels' => null]);

        $options = LeadChannelCatalog::options((int) $this->owner->id);

        $this->assertSame(
            ['website' => 'เว็บไซต์', 'phone' => 'โทรศัพท์', 'line' => 'ไลน์ (LINE)', 'facebook' => 'เฟซบุ๊ก (Facebook)',
                'referral' => 'แนะนำ / บอกต่อ', 'walk_in' => 'ติดต่อหน้างาน', 'email' => 'อีเมล', 'other' => 'อื่นๆ', ],
            $options
        );
        $this->assertSame(LeadChannelCatalog::DEFAULTS, $options);
    }

    public function test_lead_channel_admin_rows_drive_options_and_skip_garbage(): void
    {
        $this->save(['lead_channels_rows' => [
            ['value' => 'agent', 'label' => 'ตัวแทนจำหน่าย'],
            ['value' => 'BAD VALUE!', 'label' => 'ต้องถูกข้าม'],
            ['value' => 'LINE', 'label' => 'LINE ใหม่'],
        ]]);

        $options = LeadChannelCatalog::options((int) $this->owner->id);

        $this->assertSame(['agent' => 'ตัวแทนจำหน่าย', 'line' => 'LINE ใหม่'], $options);
        $this->assertTrue(LeadChannelCatalog::isValid('agent', (int) $this->owner->id));
        $this->assertFalse(LeadChannelCatalog::isValid('website', (int) $this->owner->id));
    }

    public function test_lead_channel_removed_value_still_displays_via_legacy_fallback(): void
    {
        $this->save(['lead_channels_rows' => [['value' => 'agent', 'label' => 'ตัวแทนจำหน่าย']]]);

        // ช่องทางเดิมที่ถูกนำออกแล้ว ยังแสดงชื่อไทยเดิมได้
        $this->assertSame('ไลน์ (LINE)', LeadChannelCatalog::label('line', (int) $this->owner->id));
        $this->assertSame('ตัวแทนจำหน่าย', LeadChannelCatalog::label('agent', (int) $this->owner->id));
        // ค่าที่ไม่เคยรู้จักเลย = แสดงค่าดิบ; ว่าง = '-'
        $this->assertSame('webinar', LeadChannelCatalog::label('webinar', (int) $this->owner->id));
        $this->assertSame('-', LeadChannelCatalog::label(null, (int) $this->owner->id));
    }

    public function test_lead_channel_clearing_all_rows_restores_defaults(): void
    {
        $this->save(['lead_channels_rows' => [['value' => 'agent', 'label' => 'ตัวแทนจำหน่าย']]]);
        $this->save(['lead_channels_rows' => []]);

        $stored = GeneralSetting::query()->where('parent_id', $this->owner->id)->value('lead_channels');
        $this->assertNull($stored);
        $this->assertArrayHasKey('website', LeadChannelCatalog::options((int) $this->owner->id));
    }

    public function test_lead_channel_rows_are_capped_at_twenty(): void
    {
        $rows = [];
        foreach (range(1, 25) as $i) {
            $rows[] = ['value' => 'channel_' . $i, 'label' => 'ช่องทาง ' . $i];
        }
        $this->save(['lead_channels_rows' => $rows]);

        $this->assertCount(20, LeadChannelCatalog::options((int) $this->owner->id));
    }

    public function test_lead_channel_json_column_cannot_be_set_directly(): void
    {
        $this->actingAs($this->owner)
            ->post(route('general-settings.store'), ['lead_channels' => '[{"value":"hacked","label":"แฮ็ก"}]'])
            ->assertRedirect();

        $stored = GeneralSetting::query()->where('parent_id', $this->owner->id)->value('lead_channels');
        $this->assertNotSame('[{"value":"hacked","label":"แฮ็ก"}]', $stored);
    }
}
