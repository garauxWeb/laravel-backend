<?php

namespace App\Traits;

trait TaskScopes
{
    /**
     * Filter tasks by user.
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Filter completed tasks.
     */
    public function scopeCompleted($query)
    {
        return $query->where('completed', true);
    }

    /**
     * Filter incomplete tasks.
     */
    public function scopePending($query)
    {
        return $query->where('completed', false);
    }

    /**
     * Filter high-priority tasks.
     */
    public function scopeUrgent($query)
    {
        return $query->where('priority', 'high');
    }

    /**
     * Filter tasks past their deadline.
     */
    public function scopeExpired($query)
    {
        return $query->whereNotNull('deadline')
            ->where('deadline', '<', now()->startOfDay());
    }

    /**
     * Order tasks by most recently created.
     */
    public function scopeRecent($query)
    {
        return $query->latest();
    }
}
