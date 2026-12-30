<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsMarketingDocuments;
use Tests\TestCase;

/** ข้อ #17: ตราประทับฉบับสมบูรณ์และหมายเหตุเฉพาะลูกค้า */
class QuotationStampAndRemarksTest extends TestCase
{
    use BuildsMarketingDocuments, DatabaseTransactions;

    public function test_stamp_follows_the_document_status(): void
    {
        $this->actingAs($this->person('Marketing', ['show quotation']));
        $quotation = $this->quotation(50000, ['approval_status' => 'pending_executive']);
        $document = fn () => $this->get(route('quotation.document', encrypt($quotation->id)))->assertOk()->getContent();
        foreach ([$document(), $this->pdfHtml($quotation)] as $html) {
            $this->assertStringContainsString('ฉบับร่าง / รอการอนุมัติ', $html);
            $this->assertStringNotContainsString('เอกสารฉบับสมบูรณ์', $html);
        }

        $quotation->update(['approval_status' => 'approved', 'mk_manager_reviewed_at' => '2026-12-15 10:00:00']);
        foreach ([$document(), $this->pdfHtml($quotation)] as $html) {
            $this->assertStringContainsString('เอกสารฉบับสมบูรณ์', $html);
            $this->assertStringContainsString('15/12/2569', $html);
        }
        $this->setting('quotation_complete_stamp_enabled', '0');
        $this->assertStringNotContainsString('เอกสารฉบับสมบูรณ์', $this->pdfHtml($quotation));

        $quotation->void('ทดสอบยกเลิก', (int) $this->owner->id);
        foreach ([$document(), $this->pdfHtml($quotation)] as $html) {
            $this->assertStringContainsString('ยกเลิก / VOID', $html);
            $this->assertStringNotContainsString('เอกสารฉบับสมบูรณ์', $html);
        }
        $this->assertStringStartsWith('%PDF', $this->get(route('quotation.pdf', encrypt($quotation->id)))->assertOk()->getContent());
    }

    public function test_marketing_edits_freely_before_approval_only(): void
    {
        $mk = $this->person('Marketing');
        $quotation = $this->quotation();
        $url = route('marketing.workflow.quotation.remarks', $quotation->id);
        $this->actingAs($mk)->patch($url, ['notes' => 'ราคาพิเศษ', 'footer_note_1' => 'เฉพาะรายนี้', 'footer_note_2' => ''])->assertSessionHas('success');
        $quotation->refresh();
        $notes = quotationFooterNotes($quotation);
        $this->assertSame(['ราคาพิเศษ', 'เฉพาะรายนี้', ''], [$quotation->notes, $notes[1], $notes[2]]);
        $this->assertSame(0, DB::table('document_revisions')->where('document_id', $quotation->id)->where('document_type', 'quotation')->count());

        $quotation->update(['approval_status' => 'pending_mk_manager']);
        $this->patch($url, ['notes' => 'แก้ระหว่างรอ'])->assertSessionHas('error');
        $quotation->update(['approval_status' => 'approved']);
        $this->patch($url, ['notes' => 'แก้หลังอนุมัติ', 'edit_reason' => 'x'])->assertForbidden();
        $this->assertSame('ราคาพิเศษ', $quotation->fresh()->notes);
    }

    public function test_manager_changes_wording_after_approval_and_the_old_copy_is_kept(): void
    {
        $manager = $this->person('Marketing Manager', ['show quotation']);
        $quotation = $this->quotation(50000, ['approval_status' => 'approved', 'notes' => 'ข้อความเดิม', 'mk_manager_reviewed_at' => now()]);
        $url = route('marketing.workflow.quotation.remarks', $quotation->id);
        $this->actingAs($manager)->patch($url, ['notes' => 'ใหม่'])->assertSessionHasErrors('edit_reason');
        $this->patch($url, ['notes' => 'ข้อความใหม่', 'edit_reason' => 'แก้คำผิด'])->assertSessionHas('success');

        $quotation->refresh();
        $this->assertSame(['approved', 1, 'ข้อความใหม่'], [$quotation->approval_status, (int) $quotation->revision_no, $quotation->notes]);
        $this->assertSame(['update_remarks'], $this->logged('quotation', $quotation->id));
        $revision = DB::table('document_revisions')->where('document_type', 'quotation')->where('document_id', $quotation->id)->sole();
        $this->assertSame('ข้อความเดิม', json_decode($revision->snapshot, true)['quotation']['notes']);
        Storage::disk('local')->assertExists($revision->snapshot_pdf_path);
        $this->get(route('marketing.v24.quotation.show', $quotation->id))->assertOk()->assertSee('เปิดฉบับเดิม');
        $pdf = route('marketing.workflow.quotation.revision-pdf', [$quotation->id, $revision->id]);
        $this->assertStringStartsWith('%PDF', $this->get($pdf)->assertOk()->getContent());
        $this->actingAs($this->person('Resource'))->get($pdf)->assertForbidden();
    }

    public function test_material_change_goes_back_for_approval(): void
    {
        $this->setting('marketing_quotation_executive_threshold', '100000');
        $manager = $this->person('Marketing Manager');
        foreach ([50000 => 'pending_mk_manager', 150000 => 'pending_executive'] as $monthly => $expected) {
            $quotation = $this->quotation($monthly, ['approval_status' => 'approved', 'customer_status' => 'accepted', 'executive_reviewed_by' => $this->owner->id]);
            $this->actingAs($manager)->patch(route('marketing.workflow.quotation.remarks', $quotation->id), [
                'notes' => 'เปลี่ยนเงื่อนไข', 'edit_reason' => 'ลูกค้าขอเปลี่ยนความรับผิด', 'affects_material_terms' => 1,
            ])->assertSessionHas('success');
            $quotation->refresh();
            $this->assertSame([$expected, 2, 'pending', null], [$quotation->approval_status, (int) $quotation->revision_no, $quotation->customer_status, $quotation->executive_reviewed_by]);
            $this->assertSame(['remarks_material_change_reapproval'], $this->logged('quotation', $quotation->id));
        }
        $locked = $this->quotation(50000, ['approval_status' => 'approved']);
        $this->contractFor($locked);
        $this->patch(route('marketing.workflow.quotation.remarks', $locked->id), ['notes' => 'x', 'edit_reason' => 'y', 'affects_material_terms' => 1])->assertSessionHas('error');
        $this->assertSame('approved', $locked->fresh()->approval_status);
    }
}
