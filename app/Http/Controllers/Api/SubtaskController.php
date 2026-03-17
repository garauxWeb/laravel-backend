<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subtask;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Manages subtasks nested under a parent task.
 */
class SubtaskController extends Controller
{
    /**
     * List all subtasks for a given task.
     */
    public function index(Task $task): JsonResponse
    {
        if ($this->isUnauthorized($task->user_id)) {
            return $this->unauthorizedResponse();
        }

        return response()->json($task->subtasks);
    }

    /**
     * Create a new subtask under the given task.
     */
    public function store(Request $request, Task $task): JsonResponse
    {
        if ($this->isUnauthorized($task->user_id)) {
            return $this->unauthorizedResponse();
        }

        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
        ]);

        $subtask = $task->subtasks()->create($validated);

        return response()->json($subtask, 201);
    }

    /**
     * Update an existing subtask.
     */
    public function update(Request $request, Subtask $subtask): JsonResponse
    {
        if ($this->isUnauthorized($subtask->task->user_id)) {
            return $this->unauthorizedResponse();
        }

        $validated = $request->validate([
            'title'       => 'sometimes|required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'completed'   => 'sometimes|boolean',
        ]);

        $subtask->update($validated);

        return response()->json($subtask);
    }

    /**
     * Delete a subtask.
     */
    public function destroy(Subtask $subtask): JsonResponse
    {
        if ($this->isUnauthorized($subtask->task->user_id)) {
            return $this->unauthorizedResponse();
        }

        $subtask->delete();

        return response()->json(null, 204);
    }

    // ==================== PRIVATE HELPERS ====================

    // Checks if the authenticated user does not own the resource
    private function isUnauthorized(int $ownerId): bool
    {
        return $ownerId !== auth()->id();
    }

    // Returns a standardized 403 Unauthorized JSON response
    private function unauthorizedResponse(): JsonResponse
    {
        return response()->json(['message' => 'Unauthorized'], 403);
    }
}
