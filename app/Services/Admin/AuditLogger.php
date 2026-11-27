<?php

namespace App\Services\Admin;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * Writes small before/after snapshots for every sensitive admin mutation.
 */
final class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function log(
        string $action,
        string $entityType,
        ?int $entityId,
        ?array $before = null,
        ?array $after = null,
    ): AuditLog {
        return AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before_snapshot' => $this->snapshot($before),
            'after_snapshot' => $this->snapshot($after),
        ]);
    }

    /**
     * @param  array<int, string>  $only
     */
    public function updated(string $action, Model $model, array $only = []): AuditLog
    {
        $changes = $model->getChanges();
        $previous = $model->getPrevious() ?? [];

        $before = Arr::only($previous, $only === [] ? array_keys($changes) : $only);
        $after = Arr::only($model->getAttributes(), $only === [] ? array_keys($changes) : $only);

        return $this->log($action, class_basename($model), $model->getKey(), $before, $after);
    }

    /**
     * @param  array<string, mixed>|null  $data
     */
    private function snapshot(?array $data): ?string
    {
        if ($data === null || $data === []) {
            return null;
        }

        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $json === false ? null : mb_substr($json, 0, 2000);
    }
}
