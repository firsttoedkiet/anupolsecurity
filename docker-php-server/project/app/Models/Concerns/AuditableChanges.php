<?php

namespace App\Models\Concerns;

use App\Models\ModelAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;
use WeakMap;

/**
 * Record field-level before/after audit rows for create/update/force-delete/restore.
 *
 * Auditing failures are always swallowed (logged) so they can never break the
 * business write that triggered them.
 */
trait AuditableChanges
{
    /**
     * Original attributes captured on retrieve, used as a defensive fallback
     * when getOriginal() is not populated (WeakMap avoids leaks).
     *
     * @var WeakMap<Model, array<string, mixed>>|null
     */
    protected static ?WeakMap $auditableOriginals = null;

    public static function bootAuditableChanges(): void
    {
        static::retrieved(function (Model $model): void {
            $model->rememberAuditableOriginal();
        });

        static::created(function (Model $model): void {
            $model->writeModelAudit(
                'created',
                null,
                $model->filterAuditableAttributes($model->getAttributes())
            );
        });

        static::updated(function (Model $model): void {
            $model->recordAuditableUpdate();
        });

        static::deleting(function (Model $model): void {
            // Soft deletes without a force flag are "void" operations handled by
            // the Voidable trait (which has its own history trail), so only hard
            // deletes / force deletes belong in model_audits.
            $usesSoftDeletes = method_exists($model, 'isForceDeleting');
            $isForceDeleting = $usesSoftDeletes && $model->isForceDeleting();

            if (! $usesSoftDeletes || $isForceDeleting) {
                $model->writeModelAudit(
                    'deleted',
                    $model->filterAuditableAttributes($model->getAttributes()),
                    null
                );
            }
        });

        // restored() มีเฉพาะโมเดลที่ใช้ SoftDeletes (เช่น User/GeneralSetting ไม่มี)
        if (in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::restored(function (Model $model): void {
                $model->writeModelAudit(
                    'restored',
                    null,
                    $model->filterAuditableAttributes($model->getAttributes())
                );
            });
        }
    }

    public function rememberAuditableOriginal(): void
    {
        try {
            if (static::$auditableOriginals === null) {
                static::$auditableOriginals = new WeakMap();
            }

            static::$auditableOriginals[$this] = $this->getAttributes();
        } catch (Throwable $e) {
            Log::warning('Model audit original snapshot failed: '.$e->getMessage());
        }
    }

    protected function recordAuditableUpdate(): void
    {
        try {
            $changes = $this->getChanges();

            if ($changes === []) {
                return;
            }

            $original = $this->getOriginal();

            if (static::$auditableOriginals !== null && isset(static::$auditableOriginals[$this])) {
                // Snapshot first; the live original wins where present.
                $original = array_merge(static::$auditableOriginals[$this], $original);
            }

            $before = [];
            $after = [];

            foreach ($changes as $key => $newValue) {
                $key = (string) $key;

                if (! $this->isAuditableKey($key)) {
                    continue;
                }

                $before[$key] = $this->redactAuditableValue($key, $original[$key] ?? null);
                $after[$key] = $this->redactAuditableValue($key, $newValue);
            }

            if ($after === []) {
                return;
            }

            $this->writeModelAudit('updated', $before, $after);
        } catch (Throwable $e) {
            Log::warning('Model audit update capture failed: '.$e->getMessage());
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function filterAuditableAttributes(array $attributes): array
    {
        $filtered = [];

        foreach ($attributes as $key => $value) {
            $key = (string) $key;

            if (! $this->isAuditableKey($key)) {
                continue;
            }

            $filtered[$key] = $this->redactAuditableValue($key, $value);
        }

        return $filtered;
    }

    public function isAuditableKey(string $key): bool
    {
        return ! in_array($key, [
            'created_at',
            'updated_at',
            'deleted_at',
            'remember_token',
        ], true);
    }

    /**
     * @param  mixed  $value
     * @return mixed
     */
    public function redactAuditableValue(string $key, $value)
    {
        return preg_match('/password|token|secret|remember/i', $key) ? '[REDACTED]' : $value;
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    protected function writeModelAudit(string $event, ?array $before, ?array $after, ?string $reason = null): void
    {
        try {
            ModelAudit::create([
                'table_name' => $this->getTable(),
                'record_id' => $this->getKey(),
                'event' => $event,
                'user_id' => $this->resolveAuditUserId(),
                'parent_id' => $this->resolveAuditParentId(),
                'before' => $before,
                'after' => $after,
                'reason' => $reason,
                'ip_address' => $this->resolveAuditIpAddress(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Model audit write failed: '.$e->getMessage(), [
                'table' => $this->getTable(),
                'event' => $event,
            ]);
        }
    }

    protected function resolveAuditUserId(): ?int
    {
        try {
            if (function_exists('auth') && auth()->check()) {
                return (int) auth()->id();
            }
        } catch (Throwable $e) {
            // No auth context.
        }

        return null;
    }

    protected function resolveAuditParentId(): ?int
    {
        if (function_exists('auth') && auth()->check()) {
            try {
                if (function_exists('parentId')) {
                    return (int) parentId();
                }
            } catch (Throwable $e) {
                // Fall through to the model value.
            }
        }

        $parentId = $this->getAttribute('parent_id');

        return $parentId !== null ? (int) $parentId : null;
    }

    protected function resolveAuditIpAddress(): ?string
    {
        try {
            if (function_exists('request')) {
                $ip = request()->ip();

                return is_string($ip) ? substr($ip, 0, 45) : null;
            }
        } catch (Throwable $e) {
            // No HTTP context.
        }

        return null;
    }
}
