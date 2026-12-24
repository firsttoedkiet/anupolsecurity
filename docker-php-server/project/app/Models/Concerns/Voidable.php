<?php

namespace App\Models\Concerns;

use App\Models\VoidHistory;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

/**
 * Soft-delete based cancellation ("void") with an immutable reason trail.
 *
 * Public API (other code depends on this exact signature):
 *   void(?string $reason, int $userId): void
 *   restoreVoided(?string $reason, int $userId): void
 *   voidHistories(): MorphMany
 *   isVoided(): bool
 */
trait Voidable
{
    use SoftDeletes;

    /**
     * Void (soft delete) the record and record why.
     *
     * @throws InvalidArgumentException
     */
    public function void(?string $reason, int $userId): void
    {
        if (trim((string) $reason) === '') {
            throw new InvalidArgumentException('กรุณาระบุเหตุผลการยกเลิก');
        }

        if ($this->isVoided()) {
            throw new InvalidArgumentException('รายการนี้ถูกยกเลิกแล้ว');
        }

        $this->recordVoidHistory('void', trim((string) $reason), $userId);

        $this->delete();
    }

    /**
     * Restore a previously voided record and record why.
     *
     * @throws InvalidArgumentException
     */
    public function restoreVoided(?string $reason, int $userId): void
    {
        if (trim((string) $reason) === '') {
            throw new InvalidArgumentException('กรุณาระบุเหตุผลการยกเลิก');
        }

        $this->recordVoidHistory('restore', trim((string) $reason), $userId);

        $this->restore();
    }

    public function voidHistories(): MorphMany
    {
        return $this->morphMany(VoidHistory::class, 'voidable')->latest('id');
    }

    public function isVoided(): bool
    {
        return $this->getAttribute('deleted_at') !== null;
    }

    protected function recordVoidHistory(string $action, string $reason, int $userId): void
    {
        VoidHistory::create([
            'voidable_type' => $this->getMorphClass(),
            'voidable_id' => $this->getKey(),
            'action' => $action,
            'reason' => $reason,
            'user_id' => $userId,
            'parent_id' => $this->resolveVoidParentId(),
            'ip_address' => $this->resolveVoidIpAddress(),
        ]);
    }

    /**
     * parentId() when an authenticated tenant context exists, otherwise the
     * model's own parent_id (keeps CLI/queue writes meaningful).
     */
    protected function resolveVoidParentId(): ?int
    {
        if (function_exists('auth') && auth()->check()) {
            try {
                if (function_exists('parentId')) {
                    return (int) parentId();
                }

                return (int) auth()->id();
            } catch (\Throwable $e) {
                // Fall through to the model value.
            }
        }

        $parentId = $this->getAttribute('parent_id');

        return $parentId !== null ? (int) $parentId : null;
    }

    protected function resolveVoidIpAddress(): ?string
    {
        try {
            if (function_exists('request')) {
                $ip = request()->ip();

                return is_string($ip) ? substr($ip, 0, 45) : null;
            }
        } catch (\Throwable $e) {
            // No HTTP context (queue/CLI).
        }

        return null;
    }
}
