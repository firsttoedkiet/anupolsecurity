<?php

namespace Tests\Feature;

use App\Models\DocumentAccessLog;
use App\Models\DocumentFileVersion;
use App\Models\Leave;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

/** TOR SYS-12: ไฟล์ที่ถูกแทนที่ต้องเก็บเวอร์ชันเก่า และทุกการดาวน์โหลดต้องมีประวัติรายไฟล์ */
class DocumentFileHistoryTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;
    private Leave $leave;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->owner = User::find(1);

        $ownerRole = \Spatie\Permission\Models\Role::findByName('owner', 'web');
        $ownerRole->givePermissionTo(
            \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'manage leave', 'guard_name' => 'web'])
        );
        $this->app[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $this->owner = User::find(1);

        Storage::disk('public')->put('upload/leave/v1.pdf', 'first version');
        $this->leave = Leave::forceCreate([
            'parent_id' => $this->owner->id,
            'leave_type' => 'personal',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-02',
            'status' => 'Pending',
            'attachment' => 'v1.pdf',
        ]);
    }

    private function newLeave(): Leave
    {
        Storage::disk('public')->put('upload/leave/v2.pdf', 'second version');
        $this->leave->attachment = 'v2.pdf';
        $this->leave->save();
        $this->leave->refresh();

        return $this->leave;
    }

    public function test_replacing_a_file_archives_the_previous_version(): void
    {
        $this->actingAs($this->owner);
        $this->newLeave();

        $version = DocumentFileVersion::query()->where('module_key', 'leave')->first();
        $this->assertNotNull($version, 'ต้องมีบันทึกเวอร์ชันเก่า');
        $this->assertSame($this->leave->id, (int) $version->record_id);
        $this->assertSame('upload/leave/v1.pdf', $version->original_path);
        $this->assertSame((int) $this->owner->id, (int) $version->replaced_by);
        $this->assertStringStartsWith('document-versions/leave/'.$this->leave->id.'/attachment/', (string) $version->file_path);
        $this->assertTrue(Storage::disk('public')->exists((string) $version->file_path));
        $this->assertSame('first version', Storage::disk('public')->get((string) $version->file_path));
    }

    public function test_setting_the_first_attachment_does_not_create_a_version(): void
    {
        Storage::disk('public')->put('upload/leave/first.pdf', 'only version');
        $fresh = Leave::forceCreate([
            'parent_id' => $this->owner->id, 'leave_type' => 'sick',
            'start_date' => '2026-12-05', 'end_date' => '2026-12-06',
            'status' => 'Pending', 'attachment' => null,
        ]);
        $this->actingAs($this->owner);
        $fresh->attachment = 'first.pdf';
        $fresh->save();

        $this->assertSame(0, DocumentFileVersion::query()->where('record_id', $fresh->id)->count());
    }

    public function test_download_records_an_access_log_entry(): void
    {
        $url = URL::temporarySignedRoute('documents.download', now()->addMinutes(5), [
            'e' => 'leave', 'r' => $this->leave->id, 'f' => 'attachment',
        ]);

        $this->actingAs($this->owner)->get($url)->assertOk();

        $log = DocumentAccessLog::query()->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('leave', $log->module_key);
        $this->assertSame($this->leave->id, (int) $log->record_id);
        $this->assertSame((int) $this->owner->id, (int) $log->user_id);
        $this->assertSame('download', $log->action);
        $this->assertNotEmpty($log->ip);
    }

    public function test_history_page_lists_versions_and_accesses(): void
    {
        $this->newLeave();
        $download = URL::temporarySignedRoute('documents.download', now()->addMinutes(5), [
            'e' => 'leave', 'r' => $this->leave->id, 'f' => 'attachment',
        ]);
        $this->actingAs($this->owner)->get($download)->assertOk();

        $marker = Str::random(6);
        Storage::disk('public')->put('upload/leave/'.$marker.'.pdf', 'x');
        $this->leave->attachment = $marker.'.pdf';
        $this->leave->save();

        $url = URL::temporarySignedRoute('documents.history', now()->addMinutes(5), [
            'e' => 'leave', 'r' => $this->leave->id, 'f' => 'attachment',
        ]);
        $this->actingAs($this->owner)->get($url)->assertOk()
            ->assertSee('v2.pdf', false)
            ->assertSee('v1.pdf', false);
    }

    public function test_unsigned_history_request_is_rejected(): void
    {
        $this->actingAs($this->owner)
            ->get(route('documents.history', ['e' => 'leave', 'r' => $this->leave->id, 'f' => 'attachment']))
            ->assertStatus(403);
    }

    public function test_history_is_scoped_to_the_own_tenant(): void
    {
        $other = Leave::forceCreate([
            'parent_id' => $this->owner->id + 999, 'leave_type' => 'personal',
            'start_date' => '2026-12-01', 'end_date' => '2026-12-02',
            'status' => 'Pending', 'attachment' => 'v1.pdf',
        ]);

        $url = URL::temporarySignedRoute('documents.history', now()->addMinutes(5), [
            'e' => 'leave', 'r' => $other->id, 'f' => 'attachment',
        ]);
        $this->actingAs($this->owner)->get($url)
            ->assertRedirect(route('documents.index'))
            ->assertSessionHas('error');
    }

    public function test_version_download_requires_signature_and_scope(): void
    {
        $this->newLeave();
        $version = DocumentFileVersion::query()->where('module_key', 'leave')->firstOrFail();

        $this->actingAs($this->owner)
            ->get(route('documents.version-download', ['v' => $version->id]))
            ->assertStatus(403);

        $url = URL::temporarySignedRoute('documents.version-download', now()->addMinutes(5), ['v' => $version->id]);
        $this->actingAs($this->owner)->get($url)
            ->assertOk()
            ->assertDownload('v1.pdf');
    }
}
