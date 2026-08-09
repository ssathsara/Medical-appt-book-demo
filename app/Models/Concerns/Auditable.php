<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * @mixin Model
 */
trait Auditable
{
    protected ?array $auditSnapshotBeforeDelete = null;

    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            $model->recordAuditLog('created', null, $model->getAttributes());
        });

        static::updated(function ($model) {
            $changes = collect($model->getChanges())->except('updated_at');

            if ($changes->isEmpty()) {
                return;
            }

            $original = $changes->keys()
                ->mapWithKeys(fn ($key) => [$key => $model->getOriginal($key)])
                ->all();

            $model->recordAuditLog('updated', $original, $changes->all());
        });

        static::deleting(function ($model) {
            $model->auditSnapshotBeforeDelete = $model->getAttributes();
        });

        static::deleted(function ($model) {
            $model->recordAuditLog(
                'deleted',
                $model->auditSnapshotBeforeDelete,
                $model->getAttributes()
            );
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(function ($model) {
                $model->recordAuditLog('restored', null, $model->getAttributes());
            });
        }
    }

    public function recordAuditLog(string $action, ?array $oldValues, ?array $newValues): void
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'auditable_type' => static::class,
            'auditable_id' => $this->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => Request::ip(),
        ]);
    }

    public function auditLogs()
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }
}
