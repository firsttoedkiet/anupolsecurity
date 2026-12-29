<?php

namespace Tests\Feature;

use App\Models\CheckInLocation;
use App\Models\User;
use App\Services\CheckInLocationImportService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** TOR SYS-08: พิกัดจุดตรวจสายตรวจต้องส่งออกเป็นชุดข้อมูลแยก และนำเข้ากลับได้ตรงกัน (round-trip) */
class CheckInLocationExportImportTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::find(1);

        $ownerRole = \Spatie\Permission\Models\Role::findByName('owner', 'web');
        $ownerRole->givePermissionTo(
            \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'manage check-in location', 'guard_name' => 'web'])
        );
        $this->app[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $this->owner = User::find(1);
    }

    private function location(int $parentId, string $name): CheckInLocation
    {
        return CheckInLocation::forceCreate([
            'parent_id' => $parentId,
            'name' => $name,
            'instruction' => 'ตรวจจุดนี้ทุกผลัด',
            'latitude' => 13.75630000,
            'longitude' => 100.50180000,
            'radius' => 120,
            'is_active' => true,
            'sort_order' => 3,
        ]);
    }

    public function test_export_requires_permission(): void
    {
        $guest = User::forceCreate([
            'name' => 'ไม่มีสิทธิ์', 'type' => 'guard', 'parent_id' => $this->owner->id,
            'email' => 'no-perm-'.uniqid().'@example.test', 'password' => bcrypt('x'), 'lang' => 'thai',
        ]);
        $this->actingAs($guest)
            ->get(route('check-in-location.export'))
            ->assertRedirect();
    }

    public function test_exported_file_imports_back_with_identical_coordinates(): void
    {
        $parentId = (int) $this->owner->id;
        $name = 'จุดตรวจทดสอบ '.uniqid();
        $this->location($parentId, $name);

        $response = $this->actingAs($this->owner)
            ->get(route('check-in-location.export'))
            ->assertOk();

        $file = $response->baseResponse->getFile();
        $this->assertNotNull($file, 'ต้องได้ไฟล์ binary กลับมา');
        $bytes = file_get_contents($file->getRealPath());
        $this->assertStringStartsWith('PK', $bytes, 'ไฟล์ส่งออกต้องเป็น xlsx');

        // นำเข้ากลับแบบ tenant อื่น (เสมือนย้ายระบบ/กู้คืน) — ไม่มีชื่อเดิมใน tenant นี้จึงสร้างใหม่
        $otherParent = 987654;
        $path = tempnam(sys_get_temp_dir(), 'cil').'.xlsx';
        file_put_contents($path, $bytes);
        $file = new UploadedFile($path, 'export.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $result = app(CheckInLocationImportService::class)->importFromFile($file, $otherParent, false);
        @unlink($path);

        $this->assertSame(0, (int) ($result['failed_count'] ?? -1), json_encode($result['failed_list'] ?? [], JSON_UNESCAPED_UNICODE));
        $this->assertSame(1, (int) $result['created_count']);

        $restored = CheckInLocation::query()->where('parent_id', $otherParent)->where('name', $name)->firstOrFail();
        $this->assertSame('13.75630000', (string) $restored->latitude);
        $this->assertSame('100.50180000', (string) $restored->longitude);
        $this->assertSame(120, (int) $restored->radius);
        $this->assertSame(3, (int) $restored->sort_order);
        $this->assertTrue((bool) $restored->is_active);
        $this->assertSame('ตรวจจุดนี้ทุกผลัด', $restored->instruction);
    }
}
