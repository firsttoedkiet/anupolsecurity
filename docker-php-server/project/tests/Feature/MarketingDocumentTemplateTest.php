<?php

namespace Tests\Feature;

use App\Contracts\DocumentRepositoryInterface;
use App\Models\ContractSetting;
use App\Models\DocumentTemplate;
use App\Models\DocumentTemplateVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class MarketingDocumentTemplateTest extends TestCase
{
    use DatabaseTransactions;

    private function createUserWithPermissions(array $permissions = [], int $parentId = 0): User
    {
        $user = User::create([
            'name' => 'Test User ' . Str::random(6),
            'email' => 'mk08_' . Str::lower(Str::random(10)) . '@example.test',
            'password' => bcrypt('password'),
            'type' => $parentId === 0 ? 'owner' : 'staff',
            'parent_id' => $parentId,
            'lang' => 'thai',
            'is_active' => 1,
        ]);

        foreach ($permissions as $permissionName) {
            $perm = Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
            $user->givePermissionTo($perm);
        }

        return $user;
    }

    public function test_create_template_and_new_version_preserves_older_version(): void
    {
        $owner = $this->createUserWithPermissions(['manage contract template']);
        $this->actingAs($owner);

        $file1 = UploadedFile::fake()->create('profile-v1.pdf', 10, 'application/pdf');
        $response = $this->post(route('marketing.templates.store'), [
            'name' => 'Company Profile 2026',
            'doc_type' => DocumentTemplate::DOC_TYPE_COMPANY_PROFILE,
            'is_active' => 1,
            'body_html' => '<p>Version 1 HTML</p>',
            'change_note' => 'Initial v1',
            'file' => $file1,
        ]);

        $template = DocumentTemplate::where('parent_id', $owner->id)
            ->where('name', 'Company Profile 2026')
            ->firstOrFail();

        $response->assertRedirect(route('marketing.templates.show', $template->id));

        $v1 = $template->currentVersion;
        $this->assertNotNull($v1);
        $this->assertSame(1, $v1->version_no);
        $this->assertSame('<p>Version 1 HTML</p>', $v1->body_html);
        $v1OriginalPath = $v1->file_path;
        $v1OriginalNote = $v1->change_note;

        $repo = app(DocumentRepositoryInterface::class);
        $this->assertTrue($repo->exists($v1OriginalPath));

        // Publish version 2
        $file2 = UploadedFile::fake()->create('profile-v2.pdf', 12, 'application/pdf');
        $responseV2 = $this->post(route('marketing.templates.versions.store', $template->id), [
            'body_html' => '<p>Version 2 HTML</p>',
            'change_note' => 'Updated v2',
            'file' => $file2,
        ]);

        $responseV2->assertRedirect(route('marketing.templates.show', $template->id));

        $template->refresh();
        $v1->refresh();
        $v2 = $template->currentVersion;

        $this->assertNotNull($v2);
        $this->assertSame(2, $v2->version_no);
        $this->assertNotSame($v1->id, $v2->id);
        $this->assertSame($v2->id, $template->current_version_id);

        // Older version must remain unchanged
        $this->assertSame('<p>Version 1 HTML</p>', $v1->body_html);
        $this->assertSame($v1OriginalPath, $v1->file_path);
        $this->assertSame($v1OriginalNote, $v1->change_note);

        // Clean up temp files created during test
        $repo->delete($v1->file_path);
        $repo->delete($v2->file_path);
    }

    public function test_repository_store_exists_download_and_delete(): void
    {
        $owner = $this->createUserWithPermissions(['manage document template']);
        $this->actingAs($owner);

        $repo = app(DocumentRepositoryInterface::class);
        $fakeFile = UploadedFile::fake()->create('sample.pdf', 8, 'application/pdf');
        $storedPath = $repo->storeFile($fakeFile, 'tenant-' . $owner->id . '/quotation');

        $this->assertTrue($repo->exists($storedPath));
        $this->assertFileExists($repo->getPath($storedPath));

        $template = DocumentTemplate::create([
            'parent_id' => $owner->id,
            'doc_type' => DocumentTemplate::DOC_TYPE_QUOTATION,
            'name' => 'Download Test',
            'is_active' => true,
            'created_by' => $owner->id,
        ]);
        $version = DocumentTemplateVersion::create([
            'document_template_id' => $template->id,
            'version_no' => 1,
            'file_path' => $storedPath,
            'change_note' => 'Downloadable',
            'created_by' => $owner->id,
        ]);
        $template->update(['current_version_id' => $version->id]);

        $downloadUrl = URL::temporarySignedRoute(
            'marketing.templates.versions.download',
            now()->addMinutes(15),
            ['version' => $version->id]
        );
        $downloadResponse = $this->get($downloadUrl);
        $downloadResponse->assertOk();

        $this->assertTrue($repo->delete($storedPath));
        $this->assertFalse($repo->exists($storedPath));
    }

    public function test_unauthorized_user_is_denied(): void
    {
        $owner = $this->createUserWithPermissions(['manage contract template']);
        $unauthorized = $this->createUserWithPermissions([], $owner->id);

        $template = DocumentTemplate::create([
            'parent_id' => $owner->id,
            'doc_type' => DocumentTemplate::DOC_TYPE_CONTRACT,
            'name' => 'Protected Template',
            'is_active' => true,
            'created_by' => $owner->id,
        ]);
        $version = DocumentTemplateVersion::create([
            'document_template_id' => $template->id,
            'version_no' => 1,
            'body_html' => '<p>Secret</p>',
            'created_by' => $owner->id,
        ]);
        $template->update(['current_version_id' => $version->id]);

        $this->actingAs($unauthorized);

        $this->get(route('marketing.templates.index'))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->get(route('marketing.templates.versions.download', $version->id))
            ->assertForbidden();

        $this->getJson(route('marketing.templates.company-profiles.latest-json'))
            ->assertForbidden();
    }

    public function test_contract_setting_default_for_parent_falls_back_when_is_default_is_zero(): void
    {
        $owner = $this->createUserWithPermissions(['manage contract template']);

        $first = ContractSetting::create([
            'parent_id' => $owner->id,
            'name' => 'Fallback Contract Template',
            'is_default' => false,
        ]);

        $resolved = ContractSetting::defaultForParent($owner->id);
        $this->assertNotNull($resolved);
        $this->assertSame($first->id, $resolved->id);

        $second = ContractSetting::create([
            'parent_id' => $owner->id,
            'name' => 'Explicit Default Template',
            'is_default' => true,
        ]);

        $resolvedDefault = ContractSetting::defaultForParent($owner->id);
        $this->assertNotNull($resolvedDefault);
        $this->assertSame($second->id, $resolvedDefault->id);
    }

    public function test_sync_contract_settings_is_idempotent(): void
    {
        $owner = $this->createUserWithPermissions(['manage contract template']);
        $this->actingAs($owner);

        $setting = ContractSetting::create([
            'parent_id' => $owner->id,
            'name' => 'Legacy Service Contract',
            'contract_clause_2_1' => 'Working hours 12 hours per shift.',
            'is_default' => false,
        ]);

        $this->post(route('marketing.templates.sync-contract-settings'))
            ->assertRedirect(route('marketing.templates.index'))
            ->assertSessionHas('success');

        $this->assertSame(1, DocumentTemplate::where('parent_id', $owner->id)
            ->where('legacy_contract_setting_id', $setting->id)
            ->count());

        // Run a second time to verify idempotency
        $this->post(route('marketing.templates.sync-contract-settings'))
            ->assertRedirect(route('marketing.templates.index'))
            ->assertSessionHas('success');

        $synced = DocumentTemplate::with('versions')
            ->where('parent_id', $owner->id)
            ->where('legacy_contract_setting_id', $setting->id)
            ->get();

        $this->assertCount(1, $synced);
        $this->assertSame(DocumentTemplate::DOC_TYPE_CONTRACT, $synced->first()->doc_type);
        $this->assertCount(1, $synced->first()->versions);
    }

    public function test_latest_company_profiles_json_endpoint(): void
    {
        $owner = $this->createUserWithPermissions(['manage document template']);
        $this->actingAs($owner);

        $template = DocumentTemplate::create([
            'parent_id' => $owner->id,
            'doc_type' => DocumentTemplate::DOC_TYPE_COMPANY_PROFILE,
            'name' => 'Main Company Profile',
            'is_active' => true,
            'created_by' => $owner->id,
        ]);
        $version = DocumentTemplateVersion::create([
            'document_template_id' => $template->id,
            'version_no' => 3,
            'file_path' => 'tenant-' . $owner->id . '/company_profile/v3.pdf',
            'created_by' => $owner->id,
        ]);
        $template->update(['current_version_id' => $version->id]);

        $response = $this->getJson(route('marketing.templates.company-profiles.latest-json'));
        $response->assertOk()
            ->assertJsonFragment([
                'template_id' => $template->id,
                'name' => 'Main Company Profile',
                'version_id' => $version->id,
                'version_no' => 3,
            ]);
    }
}
