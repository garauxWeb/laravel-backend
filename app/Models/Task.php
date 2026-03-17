<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'project',
        'title',
        'description',
        'deadline',
        'priority',
        'completed'
    ];

    protected $casts = [
        'completed' => 'boolean',
        'deadline' => 'date',
    ];

    protected $appends = ['days_until_deadline', 'status'];

    // ============ RELATIONSHIPS ============

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function subtasks()
    {
        return $this->hasMany(Subtask::class)->orderBy('created_at', 'desc');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class)->orderBy('created_at', 'desc');
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class)->orderBy('created_at', 'asc');
    }

    // ============ SCOPES ============

    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopeByProject($query, $project)
    {
        return $query->where('project', $project);
    }

    public function scopeGroupedByProject($query)
    {
        return $query->orderBy('project')
            ->orderBy('created_at', 'desc');
    }

    // ============ ACCESSORS ============

    /**
     * Calculate remaining days until deadline.
     * Returns null if no deadline is set or task is completed.
     */
    public function getDaysUntilDeadlineAttribute(): ?int
    {
        if (!$this->deadline || $this->completed) {
            return null;
        }

        $days = now()->startOfDay()->diffInDays($this->deadline, false);

        return max($days, 0);
    }

    /**
     * Determine the current status of the task based on its deadline.
     * Possible values: no_deadline, expired, today, pending
     */
    public function getStatusAttribute(): string
    {
        if (!$this->deadline) {
            return 'no_deadline';
        }

        $now = Carbon::now()->startOfDay();
        $deadline = Carbon::parse($this->deadline)->startOfDay();

        if ($now->greaterThan($deadline)) {
            return 'expired';
        }

        if ($now->isSameDay($deadline)) {
            return 'today';
        }

        return 'pending';
    }
}
