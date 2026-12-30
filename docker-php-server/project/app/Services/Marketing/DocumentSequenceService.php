<?php

namespace App\Services\Marketing;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class DocumentSequenceService
{
    /**
     * Generate the next persistent sequential document number inside a MariaDB transaction.
     * Example output: "QT-2569-0001"
     *
     * $usedUpTo is the highest number already on existing documents. The counter
     * continues after it when it lags behind (documents older than the counter).
     */
    public function nextNumber(
        int $parentId,
        string $docType,
        string $prefix,
        ?string $periodKey = null,
        int $padLength = 4,
        int $usedUpTo = 0
    ): string {
        $resolvedPeriod = $periodKey !== null && $periodKey !== ''
            ? $periodKey
            : (string) ((int) date('Y') + 543);

        return DB::transaction(function () use ($parentId, $docType, $prefix, $resolvedPeriod, $padLength, $usedUpTo): string {
            $row = DB::table('document_sequences')
                ->where('parent_id', $parentId)
                ->where('doc_type', $docType)
                ->where('period_key', $resolvedPeriod)
                ->lockForUpdate()
                ->first();

            if (!$row) {
                try {
                    DB::table('document_sequences')->insert([
                        'parent_id' => $parentId,
                        'doc_type' => $docType,
                        'prefix' => $prefix,
                        'period_key' => $resolvedPeriod,
                        'last_number' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } catch (QueryException $e) {
                    // Concurrent insert won the race; re-select with row lock below.
                    $code = $e->errorInfo[1] ?? null;
                    if ($code !== 1062) {
                        throw $e;
                    }
                }

                $row = DB::table('document_sequences')
                    ->where('parent_id', $parentId)
                    ->where('doc_type', $docType)
                    ->where('period_key', $resolvedPeriod)
                    ->lockForUpdate()
                    ->first();
            }

            $next = max((int) ($row->last_number ?? 0), $usedUpTo) + 1;

            DB::table('document_sequences')
                ->where('id', $row->id)
                ->update([
                    'prefix' => $prefix,
                    'last_number' => $next,
                    'updated_at' => now(),
                ]);

            return sprintf(
                '%s-%s-%s',
                $prefix,
                $resolvedPeriod,
                str_pad((string) $next, max(1, $padLength), '0', STR_PAD_LEFT)
            );
        }, 3);
    }

    /**
     * The number nextNumber() would give now, without using it up. For display only.
     */
    public function peekNumber(int $parentId, string $docType, string $periodKey, int $usedUpTo = 0): int
    {
        $last = (int) DB::table('document_sequences')
            ->where('parent_id', $parentId)
            ->where('doc_type', $docType)
            ->where('period_key', $periodKey)
            ->value('last_number');

        return max($last, $usedUpTo) + 1;
    }
}
