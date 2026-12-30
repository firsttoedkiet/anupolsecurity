<?php

namespace Tests\Unit;

use App\Models\User;
use App\Support\DocumentSignatureSlot;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentSignatureSlotTest extends TestCase
{
    private const PNG = 'fake-png';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    private function user(bool $withSignature = false): User
    {
        $user = new User(['name' => 'สมชาย ใจดี']);
        if ($withSignature) {
            Storage::disk('local')->put('e-signatures/user.png', self::PNG);
            $user->forceFill(['e_signature_path' => 'e-signatures/user.png']);
        }

        return $user;
    }

    private function html(array $slots, array $data = []): string
    {
        return view('partials.standard-signature-block', ['slots' => $slots] + $data)->render();
    }

    public function test_image_stored_with_the_document_comes_first(): void
    {
        Storage::disk('public')->put('sign/a.png', self::PNG);

        $web = DocumentSignatureSlot::make('ผู้อนุมัติ', 'sign/a.png', $this->user(true), '2026-12-28 10:30:00', signedBySelf: true);
        $this->assertStringEndsWith('storage/sign/a.png', $web['src']);
        $this->assertNull($web['text']);

        $pdf = DocumentSignatureSlot::make('ผู้อนุมัติ', 'sign/a.png', $this->user(), '2026-12-28 10:30:00', forPdf: true);
        $this->assertSame('data:image/png;base64,' . base64_encode(self::PNG), $pdf['src']);
    }

    public function test_profile_signature_is_used_only_when_the_owner_acted(): void
    {
        $self = DocumentSignatureSlot::make('ผู้อนุมัติ', null, $this->user(true), '2026-12-28', signedBySelf: true);
        $this->assertStringStartsWith('data:image/png', $self['src']);

        $other = DocumentSignatureSlot::make('ผู้อนุมัติ', null, $this->user(true), '2026-12-28');
        $this->assertSame([null, 'สมชาย ใจดี'], [$other['src'], $other['text']]);
    }

    public function test_name_replaces_the_signature_only_after_signing(): void
    {
        $approved = DocumentSignatureSlot::make('ผู้อนุมัติ', 'sign/missing.png', $this->user(), '2026-12-28', signedBySelf: true);
        $this->assertSame([null, 'สมชาย ใจดี'], [$approved['src'], $approved['text']]);

        $printedName = DocumentSignatureSlot::make('ผู้ว่าจ้าง', null, null, null, fallbackName: 'ลูกค้า ตัวอย่าง');
        $this->assertSame([null, 'ลูกค้า ตัวอย่าง', null], [$printedName['text'], $printedName['name'], $printedName['at']]);
    }

    public function test_block_shows_the_five_parts_with_a_buddhist_date(): void
    {
        $html = $this->html([
            DocumentSignatureSlot::make('ผู้อนุมัติ', null, $this->user(), '2026-12-28 10:30:00', 'กรรมการผู้จัดการ'),
            DocumentSignatureSlot::make('ลูกค้า', null, null, null),
        ]);

        foreach (['ผู้อนุมัติ', '(สมชาย ใจดี)', 'กรรมการผู้จัดการ', 'วันที่ 28/12/2569'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringContainsString('(........................................)', $html);
        $this->assertStringContainsString('วันที่ ...../...../..........', $html);
        $this->assertStringContainsString('width: 50%', $html);
    }

    public function test_more_than_four_slots_wrap_to_three_per_row(): void
    {
        $slot = DocumentSignatureSlot::make('ช่อง', null, null, null);

        $this->assertSame(1, substr_count($this->html(array_fill(0, 4, $slot)), '<tr>'));
        $five = $this->html(array_fill(0, 5, $slot));
        $this->assertSame(2, substr_count($five, '<tr>'));
        $this->assertSame(6, substr_count($five, 'class="std-sig-cell"'));
    }

    public function test_variant_and_escaping(): void
    {
        $slot = DocumentSignatureSlot::make('<b>x</b>', null, null, null, fallbackName: '<script>');
        $html = $this->html([$slot], ['variant' => 'clean']);

        $this->assertStringContainsString('std-sig-clean', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<b>x</b>', $html);
    }

    public function test_paper_slot_keeps_the_typed_name_in_parentheses_only(): void
    {
        $html = $this->html([DocumentSignatureSlot::paper('พยาน', null, 'สมหญิง ตัวอย่าง', '2026-12-28')]);

        $this->assertStringNotContainsString('class="std-sig-text"', $html);
        $this->assertStringContainsString('ลงชื่อ...', $html);
        $this->assertStringContainsString('(สมหญิง ตัวอย่าง)', $html);
        $this->assertStringContainsString('วันที่ 28/12/2569', $html);
    }

    public function test_paper_slot_shows_a_hand_typed_date_unchanged(): void
    {
        foreach (['01/02/2569', '1 ก.พ. 2569', '2569-02-01'] as $typed) {
            $this->assertStringContainsString('วันที่ ' . $typed, $this->html([DocumentSignatureSlot::paper('ผู้จัดทำ', at: $typed)]));
        }
        $this->assertStringContainsString('วันที่ ...../...../..........', $this->html([DocumentSignatureSlot::paper('ผู้จัดทำ', at: ' ')]));
    }

    public function test_paper_slot_uses_the_stored_image_and_date_without_a_name(): void
    {
        Storage::disk('public')->put('sign/a.png', self::PNG);

        $this->assertStringContainsString('sign/a.png', $this->html([DocumentSignatureSlot::paper('พยาน', 'sign/a.png')]));
        $this->assertStringContainsString('data:image/png;base64,', $this->html([DocumentSignatureSlot::paper('พยาน', 'sign/a.png', forPdf: true)]));
        $this->assertStringContainsString('วันที่ 28/12/2569', $this->html([DocumentSignatureSlot::paper('ผู้พิจารณา', at: now()->setDate(2026, 12, 28))]));
    }

    public function test_compact_and_full_width_options(): void
    {
        $html = $this->html([DocumentSignatureSlot::paper('พยาน')], ['compact' => true, 'fullWidth' => true]);

        $this->assertStringContainsString('std-sig-compact', $html);
        $this->assertStringNotContainsString('width: 50%; margin-left: 50%', $html);
    }
}
