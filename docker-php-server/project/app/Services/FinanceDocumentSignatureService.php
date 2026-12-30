<?php

namespace App\Services;

use App\Models\CreditNoteTaxInvoice;
use App\Models\InvoiceNew;
use App\Models\Receipt;
use App\Models\User;
use App\Support\AccountType;
use App\Support\DocumentSignatureSlot;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * กฎการลงลายเซ็นของใบแจ้งหนี้ ใบเสร็จ และใบลดหนี้
 *
 * CEO เซ็นช่องผู้มีอำนาจลงนาม (ไม่บังคับก่อนอนุมัติ) ช่องอื่นฝ่ายการเงินหรือผู้มีสิทธิ์แก้ไขเป็นผู้ลง
 * เมื่ออนุมัติแล้ว ลายเซ็นที่มีอยู่เปลี่ยนไม่ได้ แต่ยังลงช่องที่ว่างได้ เช่น ลูกค้าเซ็นรับภายหลัง
 */
class FinanceDocumentSignatureService
{
    private const AUTHORIZED_ROLE = 'authorized_signatory';

    private const DOCUMENTS = [
        InvoiceNew::class => [
            'permission' => 'invoice-new',
            'images' => InvoiceNewSignatureImageService::class,
            'labels' => [
                'payment_appointment_receiver' => 'ผู้รับนัดชำระเงิน',
                'invoice_receiver' => 'ผู้รับวางบิล',
                'invoice_submitter' => 'ผู้วางบิล',
                'authorized_signatory' => 'ผู้มีอำนาจลงนาม',
            ],
        ],
        Receipt::class => [
            'permission' => 'receipt',
            'images' => ReceiptSignatureImageService::class,
            'labels' => ['recipient' => 'ผู้รับเงิน', 'authorized_signatory' => 'ผู้มีอำนาจลงนาม', 'customer' => 'ลูกค้า'],
        ],
        CreditNoteTaxInvoice::class => [
            'permission' => 'credit note tax invoice',
            'images' => CreditNoteTaxInvoiceSignatureImageService::class,
            'labels' => ['recipient' => 'ผู้รับเงิน', 'authorized_signatory' => 'ผู้มีอำนาจลงนาม', 'customer' => 'ลูกค้า'],
        ],
    ];

    /**
     * @return array<string, array{label: string, path: ?string, signer: ?string, signed_at: ?string, can_sign: bool, is_ceo_slot: bool}>
     */
    public function slots(Model $document, User $user): array
    {
        $slots = [];
        foreach (self::DOCUMENTS[$document::class]['labels'] as $role => $label) {
            $log = $document->signature_log[$role] ?? [];
            $slots[$role] = [
                'label' => $label,
                'path' => $document->{'sign_' . $role} ?: null,
                'signer' => $log['name'] ?? null,
                'signed_at' => $log['at'] ?? null,
                'can_sign' => $this->canSign($user, $document, $role),
                'is_ceo_slot' => $role === self::AUTHORIZED_ROLE,
            ];
        }

        return $slots;
    }

    /** ช่องลงนามสำหรับหน้าพิมพ์และ PDF ชื่อและวันที่มาจาก signature_log เอกสารเก่าที่ไม่มี log จะเว้นไว้ */
    public function printableSlots(Model $document, bool $forPdf = false): array
    {
        $slots = [];
        foreach (self::DOCUMENTS[$document::class]['labels'] as $role => $label) {
            $log = $document->signature_log[$role] ?? [];
            $slots[$role] = DocumentSignatureSlot::make(
                $label,
                $document->{'sign_' . $role},
                null,
                $log['at'] ?? null,
                fallbackName: $log['name'] ?? null,
                forPdf: $forPdf
            );
        }

        return $slots;
    }

    public function canSignAny(User $user, Model $document): bool
    {
        return in_array(true, array_column($this->slots($document, $user), 'can_sign'), true);
    }

    /**
     * @throws ValidationException
     */
    public function save(Model $document, User $user, Request $request): void
    {
        $roles = array_keys(self::DOCUMENTS[$document::class]['labels']);
        $requested = array_filter($roles, fn ($role) => $request->filled('signature_' . $role) || $request->boolean('signature_clear_' . $role));
        if ($requested === []) {
            $this->fail(__('กรุณาลงลายเซ็นอย่างน้อย 1 ช่อง'));
        }
        foreach ($requested as $role) {
            if (!$this->canSign($user, $document, $role)) {
                $this->fail($document->isCompleted() && $document->{'sign_' . $role}
                    ? __('เอกสารอนุมัติแล้ว เปลี่ยนหรือลบลายเซ็นไม่ได้')
                    : __('คุณไม่มีสิทธิ์ลงลายเซ็นช่องนี้'));
            }
        }

        $before = $document->only(array_map(fn ($role) => 'sign_' . $role, $roles));
        try {
            app(self::DOCUMENTS[$document::class]['images'])->syncInlineSignatures($document, $request);
        } finally {
            // ช่องแรกอาจบันทึกไปแล้วก่อนช่องถัดไปจะไม่ผ่าน จึงเทียบจากค่าที่เปลี่ยนจริง
            $document->refresh();
            $log = $document->signature_log ?? [];
            foreach ($roles as $role) {
                $path = $document->{'sign_' . $role};
                if ($path === $before['sign_' . $role]) {
                    continue;
                }
                if ($path) {
                    $log[$role] = ['user_id' => $user->id, 'name' => $user->name, 'at' => now()->toDateTimeString()];
                } else {
                    unset($log[$role]);
                }
            }
            $document->forceFill(['signature_log' => $log ?: null])->save();
        }
    }

    private function canSign(User $user, Model $document, string $role): bool
    {
        if ($document->isCompleted() && $document->{'sign_' . $role}) {
            return false;
        }

        $permission = self::DOCUMENTS[$document::class]['permission'];
        $type = AccountType::normalize($user->type);
        $isRole = static fn (string $name): bool => $type === $name || $user->actsAsType([$name]);
        if ($role === self::AUTHORIZED_ROLE) {
            return $isRole('ceo') && $user->canAny(['show ' . $permission, 'edit ' . $permission]);
        }

        return $user->can('edit ' . $permission) || ($isRole('finance') && $user->can('show ' . $permission));
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['signature' => $message]);
    }
}
