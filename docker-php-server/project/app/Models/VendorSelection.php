<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorSelection extends Model
{
    /** @var int */
    public const EVALUATION_COUNT = 10;

    /** @var int */
    public const CONTACT_ROW_COUNT = 2;

    protected $fillable = [
        'document_no',
        'company_name',
        'address',
        'phone',
        'fax',
        'social_fb_line',
        'score_grade',
        'year_established',
        'business_type',
        'products_services',
        'capacity_description',
        'contacts',
        'attach_certification',
        'attach_vat',
        'attach_id_card',
        'attach_other',
        'attach_other_specify',
        'informant_name',
        'informant_date',
        'evaluations',
        'selection_result',
        'selection_reason',
        'parent_id',
        'created_by',
    ];

    protected $casts = [
        'informant_date' => 'date',
        'contacts' => 'array',
        'evaluations' => 'array',
        'attach_certification' => 'boolean',
        'attach_vat' => 'boolean',
        'attach_id_card' => 'boolean',
        'attach_other' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateDocumentNo(int $parentId): string
    {
        $count = static::where('parent_id', $parentId)->count();
        $next = $count + 1;
        $year = (int) date('Y') + 543;

        return 'VS-' . $year . '-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function defaultContactRows(): array
    {
        $row = fn (): array => [
            'contact_name' => '',
            'department' => '',
            'phone' => '',
            'email' => '',
        ];

        return [
            $row(),
            $row(),
        ];
    }

    /**
     * @return array<int, array{result: string, remarks: string}>
     */
    public static function defaultEvaluationRows(): array
    {
        $out = [];
        for ($i = 0; $i < self::EVALUATION_COUNT; $i++) {
            $out[] = ['result' => 'na', 'remarks' => ''];
        }

        return $out;
    }

    /**
     * @return array<int, array{result: string, remarks: string}>
     */
    public function evaluationsList(): array
    {
        $raw = $this->evaluations;
        if (! is_array($raw)) {
            return self::defaultEvaluationRows();
        }
        $out = [];
        for ($i = 0; $i < self::EVALUATION_COUNT; $i++) {
            $row = $raw[$i] ?? [];
            $result = isset($row['result']) && is_string($row['result']) ? $row['result'] : 'na';
            if (! in_array($result, ['pass', 'fail', 'na'], true)) {
                $result = 'na';
            }
            $remarks = isset($row['remarks']) && is_string($row['remarks']) ? trim($row['remarks']) : '';
            $out[] = ['result' => $result, 'remarks' => $remarks];
        }

        return $out;
    }

    /**
     * @return array<int, array{contact_name: string, department: string, phone: string, email: string}>
     */
    public function contactsList(): array
    {
        $defaults = self::defaultContactRows();
        $raw = $this->contacts;
        if (! is_array($raw)) {
            return $defaults;
        }
        $out = [];
        for ($i = 0; $i < self::CONTACT_ROW_COUNT; $i++) {
            $row = isset($raw[$i]) && is_array($raw[$i]) ? $raw[$i] : [];
            $out[] = [
                'contact_name' => isset($row['contact_name']) ? trim((string) $row['contact_name']) : '',
                'department' => isset($row['department']) ? trim((string) $row['department']) : '',
                'phone' => isset($row['phone']) ? trim((string) $row['phone']) : '',
                'email' => isset($row['email']) ? trim((string) $row['email']) : '',
            ];
        }

        return $out;
    }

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

    /**
     * ประเภทสินค้า/บริการสำหรับรายงาน AVL
     */
    public function avlProductServiceCategorySummary(): string
    {
        $bt = trim((string) ($this->business_type ?? ''));
        if ($bt !== '') {
            return $bt;
        }
        $ps = trim(strip_tags((string) ($this->products_services ?? '')));

        return \Illuminate\Support\Str::limit($ps, 200, '');
    }

    /** คอลัมน์ Tel/Fax */
    public function telFaxSummaryForReport(): string
    {
        $tel = trim((string) ($this->phone ?? ''));
        $fx = trim((string) ($this->fax ?? ''));
        $parts = [];
        if ($tel !== '') {
            $parts[] = $tel;
        }
        if ($fx !== '') {
            $parts[] = 'Fax ' . $fx;
        }

        return implode(' / ', array_filter($parts));
    }
}
