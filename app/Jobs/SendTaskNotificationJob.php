<?php

namespace App\Jobs;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendTaskNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * Number of seconds to wait before retrying.
     */
    public int $backoff = 60;

    public function __construct(
        public readonly Task   $task,
        public readonly string $event  // created | updated | status_changed | deleted
    ) {}

    /**
     * Execute the job.
     * In production: send a real email via Mail::to(...)->send(...)
     * Here we simulate it with structured logging.
     */
    public function handle(): void
    {
        $assignee = $this->task->assignee;

        $context = [
            'event'      => $this->event,
            'task_id'    => $this->task->id,
            'task_title' => $this->task->title,
            'status'     => $this->task->status,
            'tenant_id'  => $this->task->tenant_id,
            'due_date'   => $this->task->due_date?->toDateString(),
            'assignee'   => $assignee ? [
                'id'    => $assignee->id,
                'name'  => $assignee->name,
                'email' => $assignee->email,
            ] : null,
            'timestamp'  => now()->toIso8601String(),
        ];

        Log::channel('task_notifications')->info(
            "[Task Notification] Event: {$this->event} | Task #{$this->task->id}: {$this->task->title}",
            $context
        );

        /*
         * ─── Real email simulation stub ──────────────────────────────
         * Uncomment when Mail is configured:
         *
         * if ($assignee) {
         *     Mail::to($assignee->email)->send(
         *         new TaskNotificationMail($this->task, $this->event)
         *     );
         * }
         */
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("[Task Notification] Job failed for task #{$this->task->id}", [
            'event'     => $this->event,
            'exception' => $exception->getMessage(),
        ]);
    }
}
