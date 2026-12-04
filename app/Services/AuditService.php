<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Writes audit log rows. The acting user may be null (console commands
 * and seeders run without an authenticated user); the row is still
 * written with a null user_id.
 *
 * Note: AuditLog casts old_values / new_values to arrays (see the WP1
 * model); pass plain arrays here.
 */
class AuditService
{
    /**
     * @param  Model|string  $entity  An Eloquent model (entity_type is
     *                                 its class, entity_id its key) or
     *                                 a plain entity-type label.
     */
    public function log(?User $user, string $action, mixed $entity, ?array $old = null, ?array $new = null): AuditLog
    {
        if ($entity instanceof Model) {
            $entityType = $entity::class;
            $entityId = $entity->getKey();
        } elseif (is_string($entity)) {
            $entityType = $entity;
            $entityId = null;
        } else {
            throw new InvalidArgumentException('Audit entity must be an Eloquent model or a string label.');
        }

        return AuditLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }
}
