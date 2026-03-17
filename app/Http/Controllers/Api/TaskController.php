<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Task;
use App\Notifications\TaskCreated;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    /**
     * List all tasks for the authenticated user with optional filters.
     * Query params: ?search=title&category_id=1&project=name
     */
    public function index(Request $request)
    {
        $query = Task::with(['subtasks', 'category'])
            ->where('user_id', auth()->id());

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('category_id')) {
            $query->byCategory($request->category_id);
        }

        if ($request->filled('project')) {
            $query->byProject($request->project);
        }

        return $query->orderBy('project', 'asc')
            ->orderBy('deadline', 'desc')
            ->get();
    }

    /**
     * List unique project names for the authenticated user.
     */
    public function projects()
    {
        $projects = Task::where('user_id', auth()->id())
            ->whereNotNull('project')
            ->distinct()
            ->pluck('project')
            ->sort()
            ->values();

        return response()->json($projects);
    }

    /**
     * Store a new task.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'project'     => 'nullable|string|max:255',
            'title'       => 'required|max:255',
            'description' => 'nullable|string',
            'deadline'    => 'nullable|date',
            'priority'    => 'required|in:low,medium,high',
        ]);

        $validated['user_id'] = auth()->id();

        $task = Task::create($validated);

        if (config('app.push_notifications_enabled', true)) {
            $request->user()->notify(new TaskCreated($task));
        }

        $task->load(['subtasks', 'category']);

        return response()->json($task, 201);
    }

    /**
     * Display a specific task.
     */
    public function show(Task $task)
    {
        $this->authorizeAccess($task);

        $task->load(['subtasks', 'category', 'comments', 'attachments']);

        return response()->json($task);
    }

    /**
     * Update an existing task.
     */
    public function update(Request $request, Task $task)
    {
        $this->authorizeAccess($task);

        $validated = $request->validate([
            'category_id' => 'sometimes|required|exists:categories,id',
            'project'     => 'nullable|string|max:255',
            'title'       => 'sometimes|required|max:255',
            'description' => 'nullable',
            'deadline'    => 'nullable|date',
            'priority'    => 'sometimes|required|in:low,medium,high',
            'completed'   => 'sometimes|boolean'
        ]);

        if (isset($validated['project']) && $validated['project'] !== $task->project && !empty($task->project)) {
            Task::where('user_id', auth()->id())
                ->where('category_id', $task->category_id)
                ->where('project', $task->project)
                ->update(['project' => $validated['project']]);
        }

        $task->update($validated);
        $task->load(['category']);

        return response()->json($task);
    }

    /**
     * Delete a task.
     */
    public function destroy(Task $task)
    {
        $this->authorizeAccess($task);

        $task->delete();

        return response()->json([
            'success' => true,
            'message' => 'Task deleted successfully'
        ]);
    }

    /**
     * Return all projects grouped by category with task statistics.
     */
    public function allProjects()
    {
        $projects = Task::where('user_id', auth()->id())
            ->whereNotNull('project')
            ->select('category_id', 'project')
            ->selectRaw('COUNT(*) as task_count')
            ->selectRaw('SUM(CASE WHEN completed = 1 THEN 1 ELSE 0 END) as completed_count')
            ->groupBy('category_id', 'project')
            ->with('category:id,key')
            ->get()
            ->map(function ($item) {
                return [
                    'category_id'     => $item->category_id,
                    'category_key'    => $item->category->key,
                    'project'         => $item->project,
                    'task_count'      => $item->task_count,
                    'completed_count' => $item->completed_count,
                    'pending_count'   => $item->task_count - $item->completed_count,
                ];
            })
            ->groupBy('category_key');

        return response()->json($projects);
    }

    /**
     * Return all tasks for a specific project within a category.
     */
    public function projectTasks(Category $category, string $project)
    {
        $tasks = Task::with(['subtasks', 'category', 'comments', 'attachments'])
            ->where('user_id', auth()->id())
            ->where('category_id', $category->id)
            ->where('project', $project)
            ->orderBy('deadline', 'asc')
            ->orderBy('created_at', 'desc')
            ->get();

        $stats = [
            'total'         => $tasks->count(),
            'completed'     => $tasks->where('completed', true)->count(),
            'pending'       => $tasks->where('completed', false)->count(),
            'high_priority' => $tasks->where('priority', 'high')->count(),
        ];

        return response()->json([
            'category' => $category,
            'project'  => $project,
            'tasks'    => $tasks,
            'stats'    => $stats,
        ]);
    }

    /**
     * Verify that the authenticated user owns the given task.
     */
    private function authorizeAccess(Task $task): void
    {
        if ($task->user_id !== auth()->id()) {
            abort(403, 'Unauthorized access.');
        }
    }
}
