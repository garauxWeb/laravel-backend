<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'order'];

    // ==================== RELATIONSHIPS ====================

    /**
     * Relationship: a category has many tasks.
     */
    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    // ==================== HELPER METHODS ====================

    /**
     * Get all unique projects in this category for a specific user.
     */
    public function projectsForUser(int $userId): SupportCollection
    {
        return Task::where('user_id', $userId)
            ->where('category_id', $this->id)
            ->whereNotNull('project')
            ->distinct()
            ->pluck('project')
            ->sort()
            ->values();
    }

    /**
     * Count how many tasks this category has for a specific user.
     */
    public function taskCountForUser(int $userId): int
    {
        return $this->tasks()
            ->where('user_id', $userId)
            ->count();
    }

    /**
     * Get all pending (incomplete) tasks in this category for a specific user.
     */
    public function pendingTasksForUser(int $userId): Collection
    {
        return $this->tasks()
            ->where('user_id', $userId)
            ->where('completed', false)
            ->get();
    }

    /**
     * Use 'key' as the route model binding identifier instead of 'id'.
     */
    public function getRouteKeyName(): string
    {
        return 'key';
    }
}
