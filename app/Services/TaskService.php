<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;

class TaskService
{
    private const CACHE_TTL     = 300;  // 5 minutes
    private const PER_PAGE_MAX  = 100;
    private const PER_PAGE_DEFAULT = 15;

    // ─── Read ──────────────────────────────────────────────────────────

    /**
     * Paginated list of tasks for the authenticated tenant, with caching.
     */
    public function listTasks(User $user, array $filters = []): LengthAwarePaginator
    {
        $perPage = min(
            (int) ($filters['per_page'] ?? self::PER_PAGE_DEFAULT),
            self::PER_PAGE_MAX
        );
        $page   = (int) ($filters['page'] ?? 1);
        $status  = $filters['status']  ?? null;
        $search  = $filters['search']  ?? null;
        $orderBy = $filters['order_by'] ?? 'created_at';
        $order   = $filters['order']   ?? 'desc';

        $cacheKey = $this->buildCacheKey($user->tenant_id, $filters, $page, $perPage);

        $query = Task::forTenant($user->tenant_id)
            ->byStatus($status)
            ->search($search)
            ->with(['creator:id,name,email', 'assignee:id,name,email'])
            ->orderBy($orderBy, $order);

        try {
            return Cache::tags(["tenant:{$user->tenant_id}:tasks"])
                ->remember($cacheKey, self::CACHE_TTL, fn () => $query->paginate($perPage));
        } catch (\Exception $e) {
            // Cache tags not supported (e.g. file/array driver) — query directly
            return $query->paginate($perPage);
        }
    }

    /**
     * Find a single task, ensuring it belongs to the user's tenant.
     */
    public function findTask(int $id, User $user): Task
    {
        $task = Task::forTenant($user->tenant_id)
            ->with(['creator:id,name,email', 'assignee:id,name,email', 'activityLogs.user:id,name'])
            ->find($id);

        if (! $task) {
            throw new ModelNotFoundException("Task #{$id} not found.");
        }

        return $task;
    }

    // ─── Write ─────────────────────────────────────────────────────────

    /**
     * Create a new task in the user's tenant.
     */
    public function createTask(array $data, User $user): Task
    {
        $task = Task::create([
            'tenant_id'   => $user->tenant_id,
            'user_id'     => $user->id,
            'assigned_to' => $data['assigned_to'] ?? null,
            'title'       => $data['title'],
            'description' => $data['description'] ?? null,
            'status'      => $data['status']       ?? Task::STATUS_TODO,
            'due_date'    => $data['due_date']      ?? null,
        ]);

        return $task->load(['creator:id,name,email', 'assignee:id,name,email']);
    }

    /**
     * Update an existing task.
     */
    public function updateTask(int $id, array $data, User $user): Task
    {
        $task = $this->findTask($id, $user);

        $task->update(array_filter([
            'assigned_to' => $data['assigned_to'] ?? $task->assigned_to,
            'title'       => $data['title']        ?? $task->title,
            'description' => $data['description']  ?? $task->description,
            'status'      => $data['status']        ?? $task->status,
            'due_date'    => $data['due_date']      ?? $task->due_date,
        ], fn ($v) => $v !== null));

        return $task->load(['creator:id,name,email', 'assignee:id,name,email']);
    }

    /**
     * Soft-delete a task.
     */
    public function deleteTask(int $id, User $user): void
    {
        $task = $this->findTask($id, $user);
        $task->delete();
    }

    // ─── Helpers ───────────────────────────────────────────────────────

    private function buildCacheKey(int $tenantId, array $filters, int $page, int $perPage): string
    {
        $parts = [
            "tenant:{$tenantId}",
            "tasks",
            "p:{$page}",
            "pp:{$perPage}",
            "s:"  . ($filters['status']  ?? 'all'),
            "q:"  . ($filters['search']  ?? ''),
            "ob:" . ($filters['order_by'] ?? 'created_at'),
            "o:"  . ($filters['order']   ?? 'desc'),
        ];

        return implode(':', $parts);
    }
}