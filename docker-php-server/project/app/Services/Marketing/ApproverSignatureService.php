<?php

namespace App\Services\Marketing;

use App\Models\Quotation;
use App\Models\SecurityEmploymentContract;
use App\Models\User;
use App\Support\DocumentSignatureSlot;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * ลายเซ็นประจำตัวผู้อนุมัติ (เก็บใน disk ส่วนตัว) และการประทับสำเนาลงเอกสารเมื่อเจ้าของกดอนุมัติ
 */
class ApproverSignatureService
{
    private const PROFILE_DISK = 'local';

    private const DOCUMENT_DISK = 'public';

    private const MAX_BYTES = 524288;

    /** ไฟล์ที่ระบบประทับมีคำนี้ในชื่อ ใช้แยกจากลายเซ็นที่วาดบนเอกสาร */
    private const STAMP_MARK = '-stamp-';

    /** คำที่ใส่แทนชื่อผู้ลงนามเมื่อสร้างสัญญาจากใบเสนอราคา ถือว่ายังไม่ระบุชื่อ */
    public const UNNAMED_SIGNATORY = 'ผู้มีอำนาจลงนาม';

    /** @var array<class-string, array<string, array{column: string, authority: string, reviewer: string}>> */
    private const APPROVER_ROLES = [
        Quotation::class => [
            'proposer' => ['column' => 'sign_proposer', 'authority' => 'manager', 'reviewer' => 'mk_manager_reviewed_by'],
            'managing_director' => ['column' => 'sign_managing_director', 'authority' => 'executive', 'reviewer' => 'executive_reviewed_by'],
        ],
        SecurityEmploymentContract::class => [
            'contractor' => ['column' => 'contractor_signature', 'authority' => 'executive', 'reviewer' => 'executive_reviewed_by'],
            'contractor_witness' => ['column' => 'contractor_witness_signature', 'authority' => 'any', 'reviewer' => 'mk_manager_reviewed_by'],
        ],
    ];

    // --- ลายเซ็นในโปรไฟล์ -------------------------------------------------

    public function saveForUser(User $user, string $binary): void
    {
        $info = @getimagesizefromstring($binary);
        if ($info === false || $info[2] !== IMAGETYPE_PNG) {
            throw ValidationException::withMessages(['signature' => __('ไฟล์ลายเซ็นไม่ใช่ PNG ที่ถูกต้อง')]);
        }
        if (strlen($binary) > self::MAX_BYTES) {
            throw ValidationException::withMessages(['signature' => __('ขนาดลายเซ็นใหญ่เกินกำหนด')]);
        }

        $old = $user->e_signature_path;
        $path = 'e-signatures/user-' . $user->id . '-' . Str::random(16) . '.png';
        Storage::disk(self::PROFILE_DISK)->put($path, $binary);
        $user->forceFill(['e_signature_path' => $path])->save();
        $this->deleteProfileFile($old);
    }

    public function removeForUser(User $user): void
    {
        $old = $user->e_signature_path;
        $user->forceFill(['e_signature_path' => null])->save();
        $this->deleteProfileFile($old);
    }

    public function decodeDataUrl(string $dataUrl): string
    {
        $prefix = 'data:image/png;base64,';
        $binary = str_starts_with($dataUrl, $prefix) ? base64_decode(substr($dataUrl, strlen($prefix)), true) : false;
        if ($binary === false) {
            throw ValidationException::withMessages(['signature' => __('รูปแบบลายเซ็นไม่ถูกต้อง')]);
        }
        if (\App\Support\SignaturePng::isBlank($binary)) {
            throw ValidationException::withMessages(['signature' => __('ยังไม่ได้วาดลายเซ็น กรุณาเซ็นชื่อในช่อง')]);
        }

        return $binary;
    }

    public function hasSignature(?User $user): bool
    {
        return $user && $user->e_signature_path
            && Storage::disk(self::PROFILE_DISK)->exists($user->e_signature_path);
    }

    public function previewDataUrl(User $user): ?string
    {
        return $this->hasSignature($user)
            ? 'data:image/png;base64,' . base64_encode(Storage::disk(self::PROFILE_DISK)->get($user->e_signature_path))
            : null;
    }

    /** สำเนาลายเซ็นในโปรไฟล์ไปเก็บกับเอกสาร คืนพาธใน disk public หรือ null เมื่อยังไม่ได้ตั้งลายเซ็น */
    public function copyToDocument(?User $user, string $directory): ?string
    {
        if (!$this->hasSignature($user)) {
            return null;
        }
        $path = trim($directory, '/') . '/user-' . $user->id . self::STAMP_MARK . Str::random(12) . '.png';
        Storage::disk(self::DOCUMENT_DISK)->put($path, Storage::disk(self::PROFILE_DISK)->get($user->e_signature_path));

        return $path;
    }

    /** ข้อความเตือนเมื่อผู้ใช้ยังไม่ได้ตั้งลายเซ็น เอกสารจะแสดงชื่อแทน */
    public static function missingNotice(): string
    {
        return __('คุณยังไม่ได้ตั้งลายเซ็น ระบบจึงแสดงชื่อของคุณแทน ตั้งลายเซ็นได้ที่เมนูโปรไฟล์ > ลายเซ็นของฉัน');
    }

    // --- ประทับลงเอกสาร ----------------------------------------------------

    /**
     * คืนข้อความเตือนเมื่อประทับไม่ได้ หรือ null เมื่อประทับแล้ว
     */
    public function stamp(Model $document, string $role, User $approver): ?string
    {
        // สัญญาพิมพ์ชื่อผู้ลงนามไว้ใต้ช่อง จึงประทับได้เฉพาะเมื่อเป็นชื่อเดียวกับผู้อนุมัติ
        if ($document instanceof SecurityEmploymentContract) {
            $nameColumn = $role === 'contractor' ? 'contractor_rep_name' : 'contractor_witness_name';
            $printedName = Str::squish((string) $document->{$nameColumn});
            if (!in_array($printedName, ['', self::UNNAMED_SIGNATORY], true) && $printedName !== Str::squish((string) $approver->name)) {
                return __('ไม่ได้ใส่ลายเซ็นอัตโนมัติ เพราะชื่อผู้ลงนามในสัญญาคือ :name ไม่ตรงกับชื่อของคุณ', ['name' => $printedName]);
            }
            $document->{$nameColumn} = $approver->name;
        }

        if (!$this->hasSignature($approver)) {
            $document->save();

            return __('คุณยังไม่ได้ตั้งลายเซ็น ระบบจึงใส่ชื่อของคุณแทน ตั้งลายเซ็นได้ที่เมนูโปรไฟล์ > ลายเซ็นของฉัน');
        }

        $column = $this->config($document, $role)['column'];
        $folder = $document instanceof Quotation ? 'upload/quotation/pads/quotation-' : 'upload/security-employment-contract/pads/sec-';
        $path = $folder . $document->getKey() . '-' . $role . self::STAMP_MARK . Str::random(8) . '.png';
        Storage::disk(self::DOCUMENT_DISK)->put($path, Storage::disk(self::PROFILE_DISK)->get($approver->e_signature_path));

        $old = $document->{$column};
        $document->{$column} = $path;
        $document->save();
        $this->deleteDocumentFile($old);

        return null;
    }

    /**
     * ล้างลายเซ็นผู้อนุมัติเมื่อเอกสารถูกส่งกลับแก้ไข เพราะเนื้อหาจะเปลี่ยนหลังเซ็น
     */
    public function clearApprovals(Model $document): void
    {
        $old = [];
        foreach (self::APPROVER_ROLES[get_class($document)] as $role) {
            $old[] = $document->{$role['column']};
            $document->{$role['column']} = null;
        }
        $document->save();
        array_map([$this, 'deleteDocumentFile'], $old);
    }

    /**
     * ผู้อนุมัติและเวลาที่พิมพ์ในช่องลงนาม ใช้ชื่อแทนลายเซ็นเมื่อผู้อนุมัติไม่ได้ตั้งลายเซ็นไว้
     * คืน null เมื่อขั้นนั้นยังไม่อนุมัติ หรือมีคนวาดลายเซ็นบนเอกสารเองจึงไม่รู้ว่าเป็นใคร
     *
     * @return array{name: string, at: mixed}|null
     */
    public static function approval(Model $document, string $role): ?array
    {
        $config = self::APPROVER_ROLES[get_class($document)][$role];
        $path = $document->{$config['column']};
        $isExecutiveStep = $config['reviewer'] === 'executive_reviewed_by';
        if ($path) {
            $approved = self::isStamped($path);
        } else {
            $status = $document instanceof Quotation ? $document->approval_status : $document->executive_approval_status;
            $approved = in_array($status, $isExecutiveStep ? ['approved'] : ['pending_executive', 'approved'], true);
        }
        $reviewer = $approved ? ($isExecutiveStep ? $document->executiveReviewer : $document->mkManagerReviewer) : null;

        return $reviewer
            ? ['name' => (string) $reviewer->name, 'at' => $document->{$isExecutiveStep ? 'executive_reviewed_at' : 'mk_manager_reviewed_at'}]
            : null;
    }

    /** ช่องลงนามสำหรับหน้าพิมพ์และ PDF ของใบเสนอราคาและสัญญา */
    public function printableSlots(Model $document, bool $forPdf = false): array
    {
        return $document instanceof Quotation
            ? $this->quotationSlots($document, $forPdf)
            : $this->contractSlots($document, $forPdf);
    }

    private function quotationSlots(Quotation $quotation, bool $forPdf): array
    {
        $approver = function (string $role, string $label, string $position) use ($quotation, $forPdf) {
            $approval = self::approval($quotation, $role);

            return DocumentSignatureSlot::make(
                $label, $quotation->{self::APPROVER_ROLES[Quotation::class][$role]['column']}, null, $approval['at'] ?? null,
                $position, $approval['name'] ?? null, $forPdf
            );
        };

        return [
            'proposer' => $approver('proposer', 'ผู้เสนอราคา', 'ผู้จัดการฝ่ายขาย'),
            'managing_director' => $approver('managing_director', 'ผู้มีอำนาจลงนาม', 'กรรมการผู้จัดการ'),
            // ข้อความเห็นชอบเป็นส่วนหนึ่งของการยืนยันสั่งจ้าง จึงคงไว้ในช่องลูกค้า
            'customer' => DocumentSignatureSlot::make(
                'ลูกค้า / ผู้ยืนยันคำสั่งซื้อ', $quotation->signatory_signature, null, null, 'เห็นชอบให้ดำเนินการตามเอกสารเสนอราคานี้', forPdf: $forPdf
            ),
        ];
    }

    private function contractSlots(SecurityEmploymentContract $contract, bool $forPdf): array
    {
        $slot = function (string $label, ?string $path, ?string $name, ?string $company, ?string $role = null) use ($contract, $forPdf) {
            $slot = DocumentSignatureSlot::make($label, $path, null, null, $company, $name, $forPdf);
            if ($role === null) {
                return $slot;
            }
            // ชื่อที่พิมพ์ในสัญญาอาจไม่ใช่ผู้อนุมัติ ใส่วันที่เฉพาะเมื่อช่องนั้นมีลายเซ็นหรือชื่อของผู้อนุมัติจริง
            $slot['text'] = self::contractNameInPlaceOfSignature($contract, $role);
            if ($slot['text'] || ($slot['src'] && self::isStamped($path))) {
                $slot['at'] = self::approval($contract, $role)['at'] ?? null;
            }

            return $slot;
        };
        $employer = $contract->employer_name_with_site;
        $contractor = $contract->contractor_company_name;

        return [
            'employer' => $slot('ผู้ว่าจ้าง', $contract->employer_signature, $contract->employer_rep_name, $employer),
            'contractor' => $slot('ผู้รับจ้าง', $contract->contractor_signature, $contract->contractor_rep_name, $contractor, 'contractor'),
            'employer_witness' => $slot('พยาน (ฝ่ายผู้ว่าจ้าง)', $contract->employer_witness_signature, $contract->employer_witness_name, $employer),
            'contractor_witness' => $slot('พยาน (ฝ่ายผู้รับจ้าง)', $contract->contractor_witness_signature, $contract->contractor_witness_name, $contractor, 'contractor_witness'),
        ];
    }

    /** ชื่อที่ใช้แทนลายเซ็นในสัญญา ใช้ได้เมื่อผู้อนุมัติเป็นคนเดียวกับชื่อที่พิมพ์ใต้ช่อง */
    public static function contractNameInPlaceOfSignature(SecurityEmploymentContract $contract, string $role): ?string
    {
        $column = self::APPROVER_ROLES[SecurityEmploymentContract::class][$role]['column'];
        $path = $contract->{$column};
        if ($path && Storage::disk(self::DOCUMENT_DISK)->exists($path)) {
            return null;
        }
        $name = self::approval($contract, $role)['name'] ?? null;
        $printed = $contract->{$role === 'contractor' ? 'contractor_rep_name' : 'contractor_witness_name'};

        return $name !== null && Str::squish($name) === Str::squish((string) $printed) ? $name : null;
    }

    public static function isStamped(?string $path): bool
    {
        return $path !== null && str_contains($path, self::STAMP_MARK);
    }

    // --- สิทธิ์แก้ลายเซ็นบนเอกสาร -------------------------------------------

    public function canChange(?User $user, string $documentClass, ?Model $document, string $role): bool
    {
        $config = self::APPROVER_ROLES[$documentClass][$role] ?? null;
        if ($config === null) {
            return true;
        }
        if (!$user) {
            return false;
        }

        $hasAuthority = match ($config['authority']) {
            'manager' => MarketingWorkflowLogService::isMarketingManager($user),
            'executive' => MarketingWorkflowLogService::isExecutive($user),
            default => true,
        };
        if (!$hasAuthority) {
            return false;
        }

        return !$document
            || !self::isStamped($document->{$config['column']})
            || (int) $document->{$config['reviewer']} === (int) $user->id;
    }

    public function authorizeRequest(Request $request, string $documentClass, ?Model $document): void
    {
        foreach (array_keys(self::APPROVER_ROLES[$documentClass]) as $role) {
            $touched = $request->filled('signature_' . $role) || $request->boolean('signature_clear_' . $role);
            if ($touched && !$this->canChange($request->user(), $documentClass, $document, $role)) {
                abort(403, __('แก้ไขลายเซ็นของผู้อนุมัติคนอื่นไม่ได้'));
            }
        }
    }

    /** @return array{column: string, authority: string, reviewer: string} */
    private function config(Model $document, string $role): array
    {
        return self::APPROVER_ROLES[get_class($document)][$role];
    }

    private function deleteProfileFile(?string $path): void
    {
        if ($path) {
            Storage::disk(self::PROFILE_DISK)->delete($path);
        }
    }

    private function deleteDocumentFile(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DOCUMENT_DISK)->delete($path);
        }
    }
}
