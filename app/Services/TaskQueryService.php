<?php

namespace App\Services;

use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TaskQueryService
{
    /**
     * Run the correct query based on the request type.
     */
    public function execute(array $interpretation, int $userId): mixed
    {
        $method = $this->getMethodForType($interpretation['type']);

        return $this->$method($interpretation, $userId);
    }

    /**
     * Map each request type to its handler method.
     */
    private function getMethodForType(string $type): string
    {
        $methods = [
            'urgent_tasks'        => 'getUrgentTasks',
            'today_tasks'         => 'getTodayTasks',
            'date_specific_tasks' => 'getDateSpecificTasks',
            'overdue_tasks'       => 'getOverdueTasks',
            'weekly_summary'      => 'getWeeklySummary',
            'project_tasks'       => 'getProjectTasks',
            'keyword_search'      => 'searchByKeywords',
            'project_statistics'  => 'getProjectStatistics',
        ];

        return $methods[$type] ?? 'getUrgentTasks';
    }

    /**
     * Get all high-priority incomplete tasks.
     */
    private function getUrgentTasks(array $_, int $userId): Collection
    {
        return Task::where('user_id', $userId)
            ->with(['subtasks', 'category', 'comments', 'attachments'])
            ->where('priority', 'high')
            ->where('completed', false)
            ->orderBy('deadline', 'asc')
            ->orderBy('project', 'asc')
            ->get();
    }

    /**
     * Get all incomplete tasks due today.
     */
    private function getTodayTasks(array $_, int $userId): Collection
    {
        return Task::where('user_id', $userId)
            ->with(['subtasks', 'category', 'comments', 'attachments'])
            ->where('completed', false)
            ->whereNotNull('deadline')
            ->whereDate('deadline', Carbon::today())
            ->orderBy('priority', 'desc')
            ->orderBy('project', 'asc')
            ->get();
    }

    /**
     * Get incomplete tasks for a specific date or date range.
     */
    private function getDateSpecificTasks(array $interpretation, int $userId): Collection
    {
        $startDate = $interpretation['date_info']['start_date'] ?? null;
        $endDate   = $interpretation['date_info']['end_date'] ?? null;

        if (!$startDate || !$endDate) {
            return collect([]);
        }

        $query = Task::where('user_id', $userId)
            ->with(['subtasks', 'category', 'comments', 'attachments'])
            ->where('completed', false)
            ->whereNotNull('deadline');

        // If start and end date are the same, filter by that specific day
        if ($startDate === $endDate) {
            $query->whereDate('deadline', $startDate);
        } else {
            $query->whereBetween('deadline', [$startDate, $endDate]);
        }

        return $query->orderBy('deadline', 'asc')
            ->orderBy('priority', 'desc')
            ->get();
    }

    /**
     * Get all incomplete tasks past their deadline.
     */
    private function getOverdueTasks(array $_, int $userId): Collection
    {
        return Task::where('user_id', $userId)
            ->with(['subtasks', 'category', 'comments', 'attachments'])
            ->where('completed', false)
            ->whereNotNull('deadline')
            ->where('deadline', '<', Carbon::today())
            ->orderBy('deadline', 'asc')
            ->get();
    }

    /**
     * Get a summary of this week's task activity.
     */
    private function getWeeklySummary(array $_, int $userId): array
    {
        $weekStart = Carbon::now()->startOfWeek();
        $weekEnd   = Carbon::now()->endOfWeek();

        return [
            'total_tasks' => Task::where('user_id', $userId)
                ->whereBetween('created_at', [$weekStart, $weekEnd])
                ->count(),
            'completed_tasks' => Task::where('user_id', $userId)
                ->where('completed', true)
                ->whereBetween('updated_at', [$weekStart, $weekEnd])
                ->count(),
            'pending_tasks' => Task::where('user_id', $userId)
                ->where('completed', false)
                ->count(),
            'expired_tasks' => Task::where('user_id', $userId)
                ->where('completed', false)
                ->whereNotNull('deadline')
                ->where('deadline', '<', Carbon::today())
                ->count(),
            'urgent_tasks' => Task::where('user_id', $userId)
                ->where('completed', false)
                ->where('priority', 'high')
                ->count(),
            'tasks_by_category' => Task::where('user_id', $userId)
                ->whereBetween('created_at', [$weekStart, $weekEnd])
                ->with('category')
                ->get()
                ->groupBy('category.key')
                ->map->count(),
            'tasks_list' => Task::where('user_id', $userId)
                ->whereBetween('created_at', [$weekStart, $weekEnd])
                ->with(['category', 'subtasks'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get(),
        ];
    }

    /**
     * Get all incomplete tasks for a specific project.
     */
    private function getProjectTasks(array $interpretation, int $userId): Collection
    {
        $projectName = $interpretation['project_name'];

        return Task::where('user_id', $userId)
            ->with(['subtasks', 'category', 'comments', 'attachments'])
            ->where('completed', false)
            ->where('project', 'like', "%{$projectName}%")
            ->orderBy('deadline', 'asc')
            ->orderBy('priority', 'desc')
            ->get();
    }

    /**
     * Search tasks by keywords in title, description, comments and subtasks.
     */
    private function searchByKeywords(array $interpretation, int $userId): Collection
    {
        $keywords = $interpretation['search_keywords'];

        if (!$keywords) {
            return collect([]);
        }

        $keywordArray = explode(' ', $keywords);

        return Task::where('user_id', $userId)
            ->with(['subtasks', 'category', 'comments', 'attachments'])
            ->where(function ($q) use ($keywordArray) {
                foreach ($keywordArray as $keyword) {
                    $q->orWhere('title', 'like', "%{$keyword}%")
                        ->orWhere('description', 'like', "%{$keyword}%")
                        ->orWhere('project', 'like', "%{$keyword}%");
                }
            })
            ->orWhereHas('comments', function ($q) use ($keywordArray) {
                $q->where(function ($subQ) use ($keywordArray) {
                    foreach ($keywordArray as $keyword) {
                        $subQ->orWhere('content', 'like', "%{$keyword}%");
                    }
                });
            })
            ->orWhereHas('subtasks', function ($q) use ($keywordArray) {
                $q->where(function ($subQ) use ($keywordArray) {
                    foreach ($keywordArray as $keyword) {
                        $subQ->orWhere('title', 'like', "%{$keyword}%")
                            ->orWhere('description', 'like', "%{$keyword}%");
                    }
                });
            })
            ->orderBy('updated_at', 'desc')
            ->get();
    }

    /**
     * Get statistics and health score for each project.
     * All tasks are fetched in one query to keep things fast.
     */
    private function getProjectStatistics(array $_, int $userId): array
    {
        // Fetch all tasks at once to keep things fast
        $allTasks = Task::where('user_id', $userId)
            ->whereNotNull('project')
            ->get();

        $grouped    = $allTasks->groupBy('project');
        $statistics = [];

        foreach ($grouped as $project => $tasks) {
            $total     = $tasks->count();
            $completed = $tasks->where('completed', true)->count();
            $overdue   = $tasks->where('completed', false)
                ->where('deadline', '<', Carbon::today()->toDateString())
                ->count();
            $urgent    = $tasks->where('completed', false)
                ->where('priority', 'high')
                ->count();

            $statistics[] = [
                'project'               => $project,
                'total_tasks'           => $total,
                'completed_tasks'       => $completed,
                'pending_tasks'         => $tasks->where('completed', false)->count(),
                'overdue_tasks'         => $overdue,
                'urgent_tasks'          => $urgent,
                'completion_percentage' => $total > 0 ? round(($completed / $total) * 100, 1) : 0,
                'health_score'          => $this->calculateProjectHealth($total, $completed, $overdue, $urgent),
            ];
        }

        // Sort by health score ascending (most problematic projects first)
        usort($statistics, fn($a, $b) => $a['health_score'] <=> $b['health_score']);

        return [
            'total_projects' => $grouped->count(),
            'projects'       => $statistics,
        ];
    }

    /**
     * Calculate a health score (0-100) for a project.
     * Lower score means the project has more problems.
     * Score is based on: completed tasks, overdue tasks, and urgent tasks.
     */
    private function calculateProjectHealth(int $total, int $completed, int $overdue, int $urgent): int
    {
        if ($total === 0) return 100;

        $completionScore = ($completed / $total) * 50;
        $overdueScore    = max(0, 30 - ($overdue * 5));
        $urgentScore     = max(0, 20 - ($urgent * 3));

        return (int) min(100, $completionScore + $overdueScore + $urgentScore);
    }
}
