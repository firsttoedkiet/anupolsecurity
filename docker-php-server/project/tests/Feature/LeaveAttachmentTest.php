<?php

namespace Tests\Feature;

use App\Models\Leave;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** DOC-09: ใบลาบนเว็บรับเฉพาะ JPG, PNG, PDF ที่ไม่เกินเพดาน */
class LeaveAttachmentTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    private User $owner;
    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        Storage::fake('public');
        $this->owner = $this->makeOwner('เจ้าของ', ['create leave', 'edit leave', 'manage leave', 'leave approve']);
        $this->employee = $this->makeAccount('พนักงานลา', 'employee', (int) $this->owner->id);
    }

    /** @param array<string, mixed> $extra */
    private function payload(array $extra = []): array
    {
        return $extra + [
            'guard_id' => $this->employee->id, 'leave_type' => 'sick', 'leave_unit' => 'day', 'reason' => 'ทดสอบไฟล์แนบ',
            'start_date' => '2027-01-11', 'end_date' => '2027-01-11',
        ];
    }

    private function leaves(): \Illuminate\Database\Eloquent\Builder
    {
        return Leave::query()->where('parent_id', $this->owner->id);
    }

    public function test_rejects_wrong_type_and_oversized_files(): void
    {
        $bad = [
            UploadedFile::fake()->create('bad.exe', 2, 'application/x-msdownload'),
            UploadedFile::fake()->create('big.pdf', fileMaxKb('document') + 1, 'application/pdf'),
        ];
        foreach ($bad as $file) {
            $this->actingAs($this->owner)->post(route('leave.store'), $this->payload(['attachment' => $file]))
                ->assertRedirect()->assertSessionHas('error');
        }

        $this->assertSame(0, $this->leaves()->count());
        $this->assertSame([], Storage::disk('public')->allFiles('upload/leave'));
    }

    public function test_accepts_pdf_and_update_uses_the_same_rule(): void
    {
        $this->actingAs($this->owner)->post(route('leave.store'), $this->payload([
            'attachment' => UploadedFile::fake()->create('ใบรับรองแพทย์.pdf', 20, 'application/pdf'),
        ]))->assertSessionMissing('error');
        $leave = $this->leaves()->sole();
        $this->assertStringEndsWith('.pdf', $leave->attachment);
        $kept = $leave->attachment;

        $this->put(route('leave.update', encrypt($leave->id)), $this->payload([
            'attachment' => UploadedFile::fake()->create('bad.exe', 2, 'application/x-msdownload'),
        ]))->assertSessionHas('error');
        $this->assertSame($kept, $leave->fresh()->attachment);
    }
}
