<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatrolUserProfile extends Model
{
    protected $fillable = [
        'user_id',
        'parent_id',
        'date_of_birth',
        'work_start_date',
        'address',
        'personal_history',
        'document',
        'other_documents',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'work_start_date' => 'date',
        'other_documents' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<int, array{name: string, file: string, is_primary?: bool}>
     */
    public function attachmentList(): array
    {
        $docs = [];

        if (! empty($this->document)) {
            $docs[] = [
                'name' => __('Guard Document'),
                'file' => $this->document,
                'is_primary' => true,
            ];
        }

        $others = $this->other_documents ?? [];
        if (! is_array($others)) {
            $others = [];
        }

        foreach ($others as $doc) {
            $file = (string) ($doc['file'] ?? '');
            if ($file === '') {
                continue;
            }
            if (! empty($this->document) && $file === $this->document) {
                continue;
            }
            $docs[] = [
                'name' => (string) ($doc['name'] ?? __('Document')),
                'file' => $file,
                'is_primary' => false,
            ];
        }

        return $docs;
    }

    public function documentUrl(?string $file, bool $isPrimary = false): ?string
    {
        if ($file === null || $file === '' || $this->user_id === null) {
            return null;
        }

        return route('patrol-user-history.attachment', [
            'userId' => $this->user_id,
            'filename' => basename($file),
        ]);
    }
}
