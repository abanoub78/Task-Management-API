<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListTasksRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Services\TaskService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function __construct(private readonly TaskService $taskService) {}

    /**
     * GET /api/tasks
     * List all tasks for the authenticated tenant (paginated, filterable).
     */
    public function index(ListTasksRequest $request): JsonResponse
    {
        $tasks = $this->taskService->listTasks($request->user(), $request->validated());

        return response()->json([
            'data' => $tasks->items(),
            'meta' => [
                'current_page' => $tasks->currentPage(),
                'per_page'     => $tasks->perPage(),
                'total'        => $tasks->total(),
                'last_page'    => $tasks->lastPage(),
                'from'         => $tasks->firstItem(),
                'to'           => $tasks->lastItem(),
            ],
            'links' => [
                'first' => $tasks->url(1),
                'last'  => $tasks->url($tasks->lastPage()),
                'prev'  => $tasks->previousPageUrl(),
                'next'  => $tasks->nextPageUrl(),
            ],
        ]);
    }

    /**
     * POST /api/tasks
     * Create a new task.
     */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = $this->taskService->createTask($request->validated(), $request->user());

        return response()->json([
            'message' => 'Task created successfully.',
            'data'    => $task,
        ], 201);
    }

    /**
     * GET /api/tasks/{id}
     * Show a single task (must belong to same tenant).
     */
    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $task = $this->taskService->findTask($id, $request->user());
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }

        return response()->json(['data' => $task]);
    }

    /**
     * PUT /api/tasks/{id}
     * Update a task (partial updates supported via `sometimes` rules).
     */
    public function update(UpdateTaskRequest $request, int $id): JsonResponse
    {
        try {
            $task = $this->taskService->updateTask($id, $request->validated(), $request->user());
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }

        return response()->json([
            'message' => 'Task updated successfully.',
            'data'    => $task,
        ]);
    }

    /**
     * DELETE /api/tasks/{id}
     * Soft-delete a task.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        try {
            $this->taskService->deleteTask($id, $request->user());
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }

        return response()->json(['message' => 'Task deleted successfully.'], 200);
    }
}
