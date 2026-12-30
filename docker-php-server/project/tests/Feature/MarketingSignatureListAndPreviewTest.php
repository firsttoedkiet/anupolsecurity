<?php

namespace Tests\Feature;

use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarketingSignatureListAndPreviewTest extends TestCase
{
    use DatabaseTransactions;

    private User $mk;
    private User $manager;
    private User $ceo;
    private User $op;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['mk' => 'mk', 'manager' => 'mk_manager', 'ceo' => 'ceo', 'op' => 'op'] as $property => $name) {
            $user = User::where('email', "test.{$name}@anupol.local")->first();
            if (!$user) {
                $this->markTestSkipped('Run MarketingWorkflowTestUsersSeeder on a local database first.');
            }
            $this->{$property} = $user;
        }
        Storage::fake('local');
        Storage::fake('public');
    }

    private function png(): string
    {
        $image = imagecreatetruecolor(60, 20);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imageline($image, 5, 5, 50, 15, imagecolorallocate($image, 0, 0, 0));
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    private function dataUrl(): string
    {
        return 'data:image/png;base64,' . base64_encode($this->png());
    }

    private function saveProfileSignature(User $user): void
    {
        $this->actingAs($user)
            ->post(route('profile.signature.update'), ['signature_mine' => $this->dataUrl()])
            ->assertSessionHas('success');
        $user->refresh();
    }

    private function quotation(array $attributes = []): Quotation
    {
        $quotation = Quotation::create($attributes + [
            'parent_id' => $this->mk->parent_id,
            'quotation_prefix_id' => 'QT-SIG-' . uniqid(),
            'client_id' => 0,
            'quotation_date' => now()->toDateString(),
            'customer_name' => 'Signature Co.',
            'work_location' => 'Rayong',
            'approval_status' => 'draft',
            'customer_status' => 'pending',
            'revision_no' => 1,
        ]);
        QuotationItem::create([
            'quotation_id' => $quotation->id, 'position' => 'รปภ.', 'day_shift_count' => 1,
            'night_shift_count' => 1, 'total_count' => 2, 'price_per_person' => 1000, 'price_per_month' => 2000,
        ]);

        return $quotation;
    }

    private function contract(array $attributes = []): SecurityEmploymentContract
    {
        return SecurityEmploymentContract::forceCreate($attributes + [
            'parent_id' => $this->mk->parent_id,
            'contract_no' => 'SIG-' . uniqid(),
            'contract_date' => '2026-01-01',
            'contractor_company_name' => 'Anupol',
            'contractor_address' => 'Khon Kaen',
            'contractor_rep_name' => $this->ceo->name,
            'employer_company_name' => 'Signature Co.',
            'employer_address' => 'Rayong',
            'employer_rep_name' => 'Boss',
            'site_location_detail' => 'Rayong',
            'contract_start_date' => '2026-02-01',
            'contract_end_date' => '2027-01-31',
            'renewal_period_months' => 12,
            'vat_rate' => 7,
            'status' => 'draft',
            'executive_approval_status' => 'pending_mk_manager',
            'customer_sign_status' => 'pending',
        ]);
    }

    public function test_profile_signature_accepts_png_only_and_can_be_removed(): void
    {
        $this->actingAs($this->ceo)->get(route('profile.signature.edit'))->assertOk();
        $this->post(route('profile.signature.update'), [])->assertSessionHasErrors('signature');
        $this->post(route('profile.signature.update'), ['signature_mine' => 'data:image/png;base64,' . base64_encode('<svg>')])
            ->assertSessionHasErrors('signature');
        $this->assertNull($this->ceo->fresh()->e_signature_path);

        $this->post(route('profile.signature.update'), ['signature_file' => UploadedFile::fake()->createWithContent('me.png', $this->png())])
            ->assertSessionHas('success');
        $path = $this->ceo->fresh()->e_signature_path;
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
        $this->assertArrayNotHasKey('e_signature_path', $this->ceo->fresh()->toArray());

        $this->delete(route('profile.signature.destroy'))->assertSessionHas('success');
        Storage::disk('local')->assertMissing($path);
    }

    public function test_quotation_is_stamped_on_approval_protected_and_cleared_on_revision(): void
    {
        $this->saveProfileSignature($this->manager);
        $this->saveProfileSignature($this->ceo);
        $quotation = $this->quotation();
        $review = fn (string $step, array $data) => $this->post(route("marketing.workflow.quotation.{$step}", $quotation->id), $data);

        // อนุมัตินอกคิวไม่ได้
        $this->actingAs($this->ceo);
        $review('executive-review', ['decision' => 'approve'])->assertSessionHas('error');
        $this->actingAs($this->manager);
        $review('mk-manager-review', ['decision' => 'approve'])->assertSessionHas('error');
        $this->assertSame('draft', $quotation->fresh()->approval_status);

        $this->actingAs($this->mk);
        $review('submit-mk-manager', []);
        $this->actingAs($this->manager);
        $review('mk-manager-review', ['decision' => 'approve'])->assertSessionHas('success');
        Storage::disk('public')->assertExists($quotation->fresh()->sign_proposer);
        $this->actingAs($this->ceo);
        $review('executive-review', ['decision' => 'approve'])->assertSessionHas('success');

        $quotation->refresh();
        $stamp = $quotation->sign_managing_director;
        Storage::disk('public')->assertExists($stamp);

        // ลบลายเซ็นในโปรไฟล์แล้ว เอกสารเดิมไม่เปลี่ยน
        $this->delete(route('profile.signature.destroy'));
        Storage::disk('public')->assertExists($stamp);

        $signUrl = route('quotation.signatures', encrypt($quotation->id));
        foreach (['proposer', 'managing_director'] as $role) {
            $this->actingAs($this->mk)->post($signUrl, ['signature_' . $role => $this->dataUrl()])->assertForbidden();
            $this->post($signUrl, ['signature_clear_' . $role => '1'])->assertForbidden();
        }
        $this->assertSame($stamp, $quotation->fresh()->sign_managing_director);
        $this->post($signUrl, ['signature_order_confirmer' => $this->dataUrl()])->assertSessionHas('success');
        $this->get(route('quotation.show', encrypt($quotation->id)))->assertOk()->assertSee('(' . e($this->ceo->name) . ')', false);

        $review('customer-response', ['decision' => 'rejected', 'customer_rejection_reason' => 'ราคาสูง']);
        $review('customer-response', ['decision' => 'revise'])->assertSessionHas('success');
        $quotation->refresh();
        $this->assertNull($quotation->sign_proposer);
        $this->assertNull($quotation->sign_managing_director);
        Storage::disk('public')->assertMissing($stamp);
        $this->get(route('quotation.edit', encrypt($quotation->id)))->assertOk()
            ->assertDontSee('name="signature_managing_director"', false)
            ->assertSee('name="signature_order_confirmer"', false);
    }

    public function test_contract_is_stamped_only_under_the_approvers_own_name(): void
    {
        $this->saveProfileSignature($this->manager);
        $this->saveProfileSignature($this->ceo);

        $contract = $this->contract();
        $this->post(route('marketing.workflow.contract.executive-review', $contract->id), ['decision' => 'approve'])->assertSessionHas('error');
        $this->actingAs($this->manager)->post(route('marketing.workflow.contract.mk-manager-review', $contract->id), ['decision' => 'approve']);
        $this->actingAs($this->ceo)->post(route('marketing.workflow.contract.executive-review', $contract->id), ['decision' => 'approve']);
        $contract->refresh();
        $this->assertSame('approved', $contract->executive_approval_status);
        Storage::disk('public')->assertExists($contract->contractor_signature);
        Storage::disk('public')->assertExists($contract->contractor_witness_signature);
        $this->assertSame($this->manager->name, $contract->contractor_witness_name);

        $other = $this->contract(['contractor_rep_name' => 'ผู้ลงนามคนอื่น', 'executive_approval_status' => 'pending_executive']);
        $this->post(route('marketing.workflow.contract.executive-review', $other->id), ['decision' => 'approve']);
        $this->assertSame('approved', $other->fresh()->executive_approval_status);
        $this->assertNull($other->fresh()->contractor_signature);

        $draft = $this->contract(['executive_approval_status' => 'draft']);
        $this->actingAs($this->mk)
            ->put(route('security-employment-contract.update', encrypt($draft->id)), ['signature_contractor' => $this->dataUrl()])
            ->assertForbidden();
        $this->get(route('security-employment-contract.edit', encrypt($draft->id)))->assertOk()
            ->assertDontSee('name="signature_contractor"', false);
    }

    public function test_contract_created_from_quotation_gets_the_executive_signature(): void
    {
        $this->saveProfileSignature($this->ceo);
        $quotation = $this->quotation(['approval_status' => 'approved', 'customer_status' => 'accepted']);
        $this->actingAs($this->mk)->post(route('marketing.workflow.quotation.create-contract', $quotation->id));
        $contract = SecurityEmploymentContract::where('quotation_id', $quotation->id)->firstOrFail();
        $contract->forceFill(['executive_approval_status' => 'pending_executive'])->save();

        $this->actingAs($this->ceo)
            ->post(route('marketing.workflow.contract.executive-review', $contract->id), ['decision' => 'approve'])
            ->assertSessionHas('success');

        $contract->refresh();
        $this->assertSame($this->ceo->name, $contract->contractor_rep_name);
        $this->assertNotNull($contract->contractor_signature);
        Storage::disk('public')->assertExists($contract->contractor_signature);
        $html = view('employment-contract.partials.signatures', ['contract' => $contract])->render();
        $this->assertStringContainsString(basename($contract->contractor_signature), $html);
    }

    public function test_quotation_pdf_downloads_with_signatures_and_a_slash_in_its_number(): void
    {
        $this->saveProfileSignature($this->manager);
        $this->saveProfileSignature($this->ceo);
        $quotation = $this->quotation(['quotation_prefix_id' => '2569/' . random_int(10000, 99999)]);
        $this->actingAs($this->mk)->post(route('marketing.workflow.quotation.submit-mk-manager', $quotation->id));
        $this->actingAs($this->manager)->post(route('marketing.workflow.quotation.mk-manager-review', $quotation->id), ['decision' => 'approve']);
        $this->actingAs($this->ceo)->post(route('marketing.workflow.quotation.executive-review', $quotation->id), ['decision' => 'approve']);
        $quotation->refresh();

        $response = $this->actingAs($this->mk)->get(route('quotation.pdf', encrypt($quotation->id)))->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('quotation-2569-', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('THSarabunNew', $response->getContent());

        // โค้ด Blade ต้องไม่หลุดออกมาในเอกสาร และต้องฝังลายเซ็นทั้งสองช่อง
        $html = view('quotation.document-pdf', ['quotation' => $quotation, 'settings' => settings(), 'isPdf' => true])->render();
        $this->assertStringNotContainsString('$stamped', $html);
        $this->assertStringNotContainsString('@endif', $html);
        $signature = base64_encode(Storage::disk('public')->get($quotation->sign_proposer));
        $this->assertStringContainsString('(' . e($this->manager->name) . ')', $html);
        $this->assertSame(2, substr_count($html, 'class="std-sig-img"'));
        $this->assertStringContainsString($signature, $html);
    }

    public function test_contract_pdf_follows_signatures_and_never_replaces_an_uploaded_file(): void
    {
        $this->saveProfileSignature($this->manager);
        $this->saveProfileSignature($this->ceo);
        $contract = $this->contract();

        $this->actingAs($this->manager)->post(route('marketing.workflow.contract.mk-manager-review', $contract->id), ['decision' => 'approve']);
        $first = $contract->fresh()->signed_attachment;
        Storage::disk('public')->assertExists($first);

        $this->actingAs($this->ceo)->post(route('marketing.workflow.contract.executive-review', $contract->id), ['decision' => 'approve']);
        $second = $contract->fresh()->signed_attachment;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        $this->assertStringStartsWith('%PDF', Storage::disk('public')->get($second));
        $this->actingAs($this->mk)->get(signedDownloadUrl('security-employment-contract.attachments.download', [encrypt($contract->id), 'signed']))->assertOk();

        // ลูกค้าขอแก้ไข ลายเซ็นถูกล้าง PDF เดิมต้องหายไปด้วย
        $this->post(route('marketing.workflow.contract.customer-sign', $contract->id), ['decision' => 'revision_requested', 'customer_revision_note' => 'แก้ที่อยู่']);
        $this->assertNull($contract->fresh()->signed_attachment);
        Storage::disk('public')->assertMissing($second);

        $uploaded = 'contracts/signed/customer.pdf';
        Storage::disk('public')->put($uploaded, 'signed by customer');
        $kept = $this->contract(['signed_attachment' => $uploaded]);
        $this->actingAs($this->manager)->post(route('marketing.workflow.contract.mk-manager-review', $kept->id), ['decision' => 'approve']);
        $this->assertSame($uploaded, $kept->fresh()->signed_attachment);
        Storage::disk('public')->assertExists($uploaded);
    }

    public function test_thai_pdf_text_gets_break_points_and_raised_tone_marks_outside_tags_only(): void
    {
        $service = app(\App\Services\ThaiPdfService::class);
        $html = $service->prepareText('<p title="ที่นี่">ผู้รับจ้างอยู่ที่นี่</p>');

        $this->assertStringStartsWith('<p title="ที่นี่">', $html);
        $this->assertStringContainsString("\u{200B}", $html);
        $this->assertStringContainsString("ที\u{F70A}", $html);
        $this->assertStringContainsString("ต\u{F70A}ำ", $service->prepareText('ต่ำ'));
        $this->assertStringContainsString('ผู้', $html);

        // เซิร์ฟเวอร์ที่ไม่มี intl
        $fallback = new \ReflectionMethod($service, 'segmentBySyllable');
        $fallback->setAccessible(true);
        $this->assertSame("รักษาความปลอดภัย|เป็นระยะเวลา", str_replace("\u{200B}", '|', $fallback->invoke($service, 'รักษาความปลอดภัยเป็นระยะเวลา')));
    }

    public function test_unapproved_contract_cannot_be_sent_or_signed(): void
    {
        $contract = $this->contract(['executive_approval_status' => 'draft']);
        $this->actingAs($this->mk);
        $this->post(route('marketing.workflow.contract.send-to-client', $contract->id))->assertSessionHas('error');
        $this->post(route('marketing.workflow.contract.customer-sign', $contract->id), ['decision' => 'signed'])->assertSessionHas('error');
        $this->assertSame('draft', $contract->fresh()->status);
        $this->assertSame('pending', $contract->fresh()->customer_sign_status);
    }

    public function test_contract_form_cannot_publish_before_approval_and_signature(): void
    {
        $this->actingAs($this->mk);
        $before = SecurityEmploymentContract::count();
        $this->post(route('security-employment-contract.store'), ['status' => 'published'])->assertSessionHas('error');
        $this->assertSame($before, SecurityEmploymentContract::count());
        $this->get(route('security-employment-contract.create'))->assertOk()->assertDontSee('value="published"', false);

        $draft = $this->contract(['executive_approval_status' => 'draft']);
        $editUrl = route('security-employment-contract.edit', encrypt($draft->id));
        $this->get($editUrl)->assertOk()->assertDontSee('value="published"', false);
        $this->put(route('security-employment-contract.update', encrypt($draft->id)), ['status' => 'published'])
            ->assertSessionHas('error', __('เผยแพร่สัญญาได้เมื่อผู้บริหารอนุมัติและลูกค้าลงนามแล้ว กรุณาบันทึกเป็นร่างแล้วส่งอนุมัติ'));
        $this->assertSame('draft', $draft->fresh()->status);

        // สัญญาเดิมที่เผยแพร่ไว้แล้วยังแก้ไขโดยคงสถานะได้
        $draft->forceFill(['status' => 'published'])->save();
        $this->get($editUrl)->assertOk()->assertSee('value="published"', false);
    }

    public function test_document_prices_are_hidden_from_roles_that_do_not_need_them(): void
    {
        $quotation = $this->quotation();
        QuotationItem::where('quotation_id', $quotation->id)->update(['price_per_month' => 73456.78]);
        $contract = $this->contract(['quotation_id' => $quotation->id]);
        $contract->forceFill(['subtotal_amount' => 73456.78, 'total_amount' => 73456.78])->save();
        $urls = [
            route('marketing.v24.quotation.show', $quotation->id),
            route('marketing.v24.contract.show', $contract->id),
        ];

        foreach (['hr' => false, 'wh' => false, 'patrol' => false, 'finance' => true, 'mk' => true, 'op' => true, 'ceo' => true] as $name => $visible) {
            $this->actingAs(User::where('email', "test.{$name}@anupol.local")->firstOrFail());
            foreach ($urls as $url) {
                $response = $this->get($url)->assertOk();
                $visible ? $response->assertSee('73,456.78') : $response->assertDontSee('73,456.78')->assertDontSee('2,000.00');
            }
        }
    }

    public function test_client_accounts_cannot_use_internal_marketing_routes(): void
    {
        $client = User::forceCreate([
            'name' => 'Client Guard', 'email' => 'client-' . uniqid() . '@example.test', 'password' => bcrypt('x'),
            'type' => 'client', 'parent_id' => $this->mk->parent_id, 'is_active' => 1, 'email_verified_at' => now(),
        ]);
        $quotation = $this->quotation();
        $contract = $this->contract(['quotation_id' => $quotation->id]);

        $this->actingAs($client);
        $this->get(route('marketing.v24.quotation.show', $quotation->id))->assertForbidden();
        $this->get(route('marketing.v24.contract.show', $contract->id))->assertForbidden();
        $this->post(route('marketing.workflow.contract.customer-sign', $contract->id), ['decision' => 'signed'])->assertForbidden();
        $this->get(route('marketing.notifications.index'))->assertOk();

        // route ใหม่ในกลุ่มนี้ต้องกันบัญชีลูกค้าด้วย ยกเว้นการแจ้งเตือนที่ใช้ร่วมกัน
        $open = collect(app('router')->getRoutes()->getRoutes())
            ->filter(fn ($route) => preg_match('#^(marketing|operations)/#', $route->uri()))
            ->reject(fn ($route) => str_starts_with($route->uri(), 'marketing/notifications'))
            ->reject(fn ($route) => in_array('staff', $route->gatherMiddleware(), true))
            ->map(fn ($route) => $route->uri())
            ->values()
            ->all();
        $this->assertSame([], $open);
    }

    public function test_quotation_list_tabs_search_and_dates(): void
    {
        $this->actingAs($this->mk);
        $tag = 'LIST' . uniqid();
        $draft = $this->quotation(['customer_name' => $tag . ' A']);
        $returned = $this->quotation(['customer_name' => $tag . ' B', 'approval_status' => 'executive_rejected']);
        $accepted = $this->quotation(['customer_name' => 'C', 'work_location' => $tag, 'approval_status' => 'approved', 'customer_status' => 'accepted']);
        $accepted->forceFill(['created_at' => now()->subDays(10)])->save();

        $all = $this->get(route('quotation.index', ['q' => $tag]))->assertOk()
            ->assertSee(route('marketing.v24.quotation.show', $draft->id))
            ->assertSee(e($this->mk->name), false);
        $this->assertEquals(['draft' => 1, 'returned' => 1, 'accepted' => 1], collect($all->viewData('statusCounts'))->sortKeysDesc()->all());

        $ids = fn (array $query) => $this->get(route('quotation.index', $query + ['q' => $tag]))->assertOk()->viewData('quotations')->pluck('id')->all();
        $this->assertSame([$returned->id], $ids(['status' => 'returned']));
        $this->assertSame([$accepted->id], $ids(['date_to' => now()->subDays(5)->toDateString()]));
        $this->assertSame([], $ids(['q' => $tag . '%_']));
        $this->get(route('quotation.index', ['date_from' => '2026-02-02', 'date_to' => '2026-01-01']))->assertSessionHasErrors('date_to');
    }

    public function test_reference_preview_respects_permission_tenant_and_locks(): void
    {
        $quotation = $this->quotation();
        $contract = $this->contract(['quotation_id' => $quotation->id, 'executive_approval_status' => 'approved']);
        $survey = SiteSurveyInfo::create([
            'parent_id' => $this->mk->parent_id, 'survey_no' => 'SV-' . uniqid(),
            'establishment_name' => '<b>Site</b>', 'status' => SiteSurveyInfo::STATUS_RETURNED,
        ]);
        $url = fn (string $type, int $id) => route('marketing.v24.reference-preview', [$type, $id]);

        $this->actingAs($this->mk);
        $this->getJson($url('contract', $contract->id))->assertOk()->assertJsonPath('edit_url', null);
        $this->getJson($url('quotation', $quotation->id))->assertOk()->assertJsonPath('edit_url', null);
        $this->assertStringContainsString('&lt;b&gt;', $this->getJson($url('survey', $survey->id))->assertOk()->json('html'));
        $contract->delete();
        $this->assertNotNull($this->getJson($url('quotation', $quotation->id))->json('edit_url'));

        $this->actingAs($this->op)->getJson($url('survey', $survey->id))->assertOk();
        $finance = User::where('email', 'test.finance@anupol.local')->first();
        if ($finance && !$finance->canAny(['show quotation', 'manage quotation', 'manage marketing workspace', 'manage op site survey'])) {
            $this->actingAs($finance)->getJson($url('quotation', $quotation->id))->assertForbidden();
        }

        $quotation->forceFill(['parent_id' => 999999])->save();
        $this->actingAs($this->mk)->getJson($url('quotation', $quotation->id))->assertNotFound();
    }
}
