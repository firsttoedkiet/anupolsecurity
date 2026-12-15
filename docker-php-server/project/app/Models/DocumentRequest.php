<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentRequest extends Model
{
    protected $fillable = [
        'parent_id',
        'request_date',
        'dar_no',
        'req_new_document',
        'req_cancel_document',
        'req_uncontrolled_copy',
        'req_change_revision',
        'req_controlled_copy',
        'req_other',
        'req_other_detail',
        'dtype_qm',
        'dtype_wi',
        'dtype_pm',
        'dtype_fm',
        'dtype_other',
        'dtype_other_detail',
        'original_document_name',
        'original_code',
        'original_revision_no',
        'original_effective_date',
        'new_revision_no',
        'new_effective_date',
        'revised_page',
        'revised_pages_count',
        'revision_details',
        'attachments_has',
        'attachments_note',
        'requester_name',
        'reviewer_name',
        'approver_name',
    ];

    protected $casts = [
        'request_date' => 'date',
        'original_effective_date' => 'date',
        'new_effective_date' => 'date',
        'req_new_document' => 'boolean',
        'req_cancel_document' => 'boolean',
        'req_uncontrolled_copy' => 'boolean',
        'req_change_revision' => 'boolean',
        'req_controlled_copy' => 'boolean',
        'req_other' => 'boolean',
        'dtype_qm' => 'boolean',
        'dtype_wi' => 'boolean',
        'dtype_pm' => 'boolean',
        'dtype_fm' => 'boolean',
        'dtype_other' => 'boolean',
        'attachments_has' => 'boolean',
        'revised_pages_count' => 'integer',
    ];

    public function distributionRows(): HasMany
    {
        return $this->hasMany(DocumentRequestDistributionRow::class)->orderBy('sort_order')->orderBy('id');
    }
}
