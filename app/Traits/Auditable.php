<?php

declare(strict_types=1);

namespace App\Traits;

use App\Services\AuditService;
use Illuminate\Support\Facades\Auth;

/**
 * Logs every create / update / delete of the using model through
 * AuditService, with the currently authenticated user.
 *
 * The user is null when no one is signed in (seeders, console
 * commands) — the audit row is still written with a null user_id.
 *
 * Do NOT apply this trait to AuditLog itself (it would log its own
 * creation endlessly). Service-level state changes (approvals,
 * disbursements, write-offs) are logged explicitly by the services
 * with specific action names such as loan.approved, in addition to
 * the generic <model>.updated row this trait writes.
 */
trait Auditable
{
    /**
     * Original attribute values captured before an update runs, so the
     * audit row can show what changed. Eloquent syncs originals after
     * the write, so the values must be captured in `updating`.
     *
     * @var array<string, array>
     */
    protected static array $auditableOldValues = [];

    public static function bootAuditable(): void
    {
        static::created(function ($model): void {
            app(AuditService::class)->log(
                Auth::user(),
                $model->auditAction('created'),
                $model,
                null,
                $model->getAttributes(),
            );
        });

        static::updating(function ($model): void {
            static::$auditableOldValues[static::auditableKey($model)] = $model->getOriginal();
        });

        static::updated(function ($model): void {
            $key = static::auditableKey($model);
            $old = static::$auditableOldValues[$key] ?? null;
            unset(static::$auditableOldValues[$key]);

            app(AuditService::class)->log(
                Auth::user(),
                $model->auditAction('updated'),
                $model,
                $old,
                $model->getChanges(),
            );
        });

        static::deleted(function ($model): void {
            app(AuditService::class)->log(
                Auth::user(),
                $model->auditAction('deleted'),
                $model,
                $model->getAttributes(),
                null,
            );
        });
    }

    protected function auditAction(string $event): string
    {
        return strtolower(class_basename(static::class)).'.'.$event;
    }

    protected static function auditableKey(mixed $model): string
    {
        return static::class.':'.($model->getKey() ?? spl_object_id($model));
    }
}
