<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * ประวัติการตรวจและส่งกลับใบวางบิล หนึ่งแถวต่อหนึ่งเหตุการณ์ ไม่แก้ย้อนหลัง
 */
class GoodsReceiptInvoiceRevision extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'missing_documents' => 'array',
        'invoice_amount' => 'decimal:2',
        'vendor_response_due_at' => 'date',
        'acted_at' => 'datetime',
    ];

    public static $actions = [
        'rejected_by_finance' => 'การเงินตีกลับ',
        'sent_to_vendor' => 'ส่งกลับให้ผู้ขายแก้ไข',
        'resubmitted' => 'ส่งฉบับแก้ไขให้การเงิน',
        'matched' => 'ผ่านการตรวจ',
    ];

    public static $discrepancyTypes = [
        'wrong_amount' => 'ยอดเงินไม่ตรงกับใบสั่งซื้อหรือใบรับของ',
        'wrong_quantity' => 'จำนวนสินค้าไม่ตรงกับที่ตรวจรับ',
        'incomplete_documents' => 'เอกสารประกอบไม่ครบ',
        'wrong_tax_info' => 'ข้อมูลใบกำกับภาษีหรือชื่อที่อยู่ไม่ถูกต้อง',
        'duplicate_invoice' => 'เลขที่ใบวางบิลหรือใบแจ้งหนี้ซ้ำ',
        'other' => 'อื่น ๆ',
    ];

    public static $missingDocOptions = [
        'invoice' => 'ใบวางบิล / ใบแจ้งหนี้',
        'tax_invoice' => 'ใบกำกับภาษี',
        'delivery_note' => 'ใบส่งของ',
    ];

    public function goodsReceipt()
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'acted_by');
    }

    /** ข้อความสาเหตุพร้อมรายชื่อเอกสารที่ขาด */
    public static function discrepancyLabel(?string $type, ?array $missing): ?string
    {
        if (!$type) {
            return null;
        }
        $label = __(self::$discrepancyTypes[$type] ?? $type);
        $names = array_map(fn ($key) => __(self::$missingDocOptions[$key] ?? $key), $missing ?? []);

        return $names === [] ? $label : $label . ' (' . __('ขาด') . ' ' . implode(', ', $names) . ')';
    }

    public function attachmentUrl(): ?string
    {
        return $this->attachment_path && Storage::disk('public')->exists($this->attachment_path)
            ? asset('storage/' . ltrim($this->attachment_path, '/'))
            : null;
    }
}
