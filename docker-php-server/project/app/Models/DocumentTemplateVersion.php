<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentTemplateVersion extends Model
{
    protected $table = 'document_template_versions';

    protected $fillable = [
        'document_template_id',
        'version_no',
        'file_path',
        'body_html',
        'change_note',
        'created_by',
    ];

    protected $casts = [
        'document_template_id' => 'integer',
        'version_no' => 'integer',
        'created_by' => 'integer',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplate::class, 'document_template_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
