<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferralForm extends Model
{
    protected $fillable = [
        'document_no',
        'subject_line',
        'recipient_line',
        'recipient_client_user_id',
        'attachment_description',
        'body_letter',
        'signatory_name',
        'signatory_position',
        'roster_org_title',
        'document_date',
        'effective_date',
        'notes',
        'parent_id',
        'created_by',
    ];

    protected $casts = [
        'document_date' => 'date',
        'effective_date' => 'date',
    ];

    /** ลูกค้า/บริษัทปลายทาง (เรียน) — user type client */
    public function recipientClient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_client_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<ReferralFormEmployee, $this>
     */
    public function employees(): HasMany
    {
        return $this->hasMany(ReferralFormEmployee::class, 'referral_form_id')->orderBy('line_no');
    }

    /**
     * @return HasMany<ReferralFormAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(ReferralFormAttachment::class, 'referral_form_id')->orderBy('line_no');
    }

    /**
     * @return HasMany<ReferralFormContact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(ReferralFormContact::class, 'referral_form_id')->orderBy('line_no');
    }

    public static function generateDocumentNo(int $parentId): string
    {
        $count = static::where('parent_id', $parentId)->count();
        $next = $count + 1;
        $year = (int) date('Y') + 543;

        return 'REF-' . $year . '-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    /** รูปแบบวันที่ไทยยาว เช่น 10 เดือน ตุลาคม พ.ศ. 2565 */
    public static function documentDateThaiLong(?Carbon $date): string
    {
        if ($date === null) {
            return '';
        }

        $months = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
            5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
            9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
        ];

        $m = $months[$date->month] ?? '';

        return $date->day . ' เดือน ' . $m . ' พ.ศ. ' . ($date->year + 543);
    }

    public function effectiveDateThaiLong(): string
    {
        return self::documentDateThaiLong($this->effective_date);
    }

    public function documentDateThaiLongFormatted(): string
    {
        return self::documentDateThaiLong($this->document_date);
    }
}
