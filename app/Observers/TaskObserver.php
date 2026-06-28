<?php

namespace App\Observers;

use App\Jobs\SendTaskNotificationJob;
use App\Models\Task;
use App\Models\TaskActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class TaskObserver
{
    public function created(Task $task): void
    {
        $this->log($task, 'created', null, $task->toArray());
        $this->clearCache($task->tenant_id);
        SendTaskNotificationJob::dispatch($task, 'created');
    }

    public function updated(Task $task): void
    {
        $oldValues = $task->getOriginal();
        $newValues = $task->getDirty();

        $action = isset($newValues['status']) ? 'status_changed' : 'updated';

        $this->log($task, $action, $oldValues, $newValues);
        $this->clearCache($task->tenant_id);

        if ($action === 'status_changed') {
            SendTaskNotificationJob::dispatch($task, 'status_changed');
        }
    }

    public function deleted(Task $task): void
    {
        $this->log($task, 'deleted', $task->toArray(), null);
        $this->clearCache($task->tenant_id);
    }

    // ─── Helpers ──────────────────────────────────────────────────────

    private function log(Task $task, string $action, ?array $old, ?array $new): void
    {
        TaskActivityLog::create([
            'task_id'    => $task->id,
            'user_id'    => Auth::id() ?? $task->user_id,
            'action'     => $action,
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }

    private function clearCache(int $tenantId): void
    {
        try {
            Cache::tags(["tenant:{$tenantId}:tasks"])->flush();
        } catch (\Exception $e) {
            // Cache tags not supported (file/array driver) — skip silently
        }
    }
}