<?php

namespace App\Models\Training;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrainingContent extends Model
{
    use SoftDeletes;

    public const TYPE_VIDEO = 'video';
    public const TYPE_PDF = 'pdf';
    public const TYPE_IMAGE = 'image';
    public const TYPE_TEXT = 'text';

    protected $table = 'training_contents';

    protected $fillable = [
        'training_course_id',
        'sort_order',
        'estimated_minutes',
        'type',
        'title',
        'body',
        'media_path',
        'external_url',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
        'estimated_minutes' => 'integer',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(TrainingCourse::class, 'training_course_id');
    }
}
