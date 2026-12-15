<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExternalTrainingRequest extends Model
{
    protected $fillable = [
        'document_no',
        'requester_name',
        'request_date',
        'course_name',
        'organizing_agency',
        'venue',
        'training_dates_text',
        'objectives',
        'signer_requester_name',
        'signer_requester_signature',
        'signer_reviewer_name',
        'signer_reviewer_signature',
        'signer_approver_name',
        'signer_approver_signature',
        'post_training_summary',
        'eval_certification',
        'eval_post_training_report',
        'eval_supervisor_evaluation',
        'eval_work_output',
        'eval_other',
        'eval_other_text',
        'signer_evidence_checker_name',
        'signer_evidence_checker_signature',
        'signer_final_approver_name',
        'signer_final_approver_signature',
        'parent_id',
        'created_by',
    ];

    protected $casts = [
        'request_date' => 'date',
        'objectives' => 'array',
        'eval_certification' => 'boolean',
        'eval_post_training_report' => 'boolean',
        'eval_supervisor_evaluation' => 'boolean',
        'eval_work_output' => 'boolean',
        'eval_other' => 'boolean',
    ];

    /**
     * @return HasMany<ExternalTrainingRequestParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(ExternalTrainingRequestParticipant::class, 'external_training_request_id')
            ->orderBy('line_no');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateDocumentNo(int $parentId): string
    {
        $count = static::where('parent_id', $parentId)->count();
        $next = $count + 1;
        $year = (int) date('Y') + 543;

        return 'ETR-' . $year . '-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    /** @return array<int, string> */
    public function objectivesList(): array
    {
        $raw = $this->objectives;
        if (! is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $line) {
            $s = is_string($line) ? trim($line) : '';
            if ($s !== '') {
                $out[] = $s;
            }
        }

        return array_values($out);
    }

    public function participantsTotalCost(): float
    {
        return (float) $this->participants->sum(fn (ExternalTrainingRequestParticipant $p) => (float) $p->cost_per_person);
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
}
