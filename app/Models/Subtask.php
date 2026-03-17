<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subtask extends Model
{
    use HasFactory;

    protected $fillable = ['task_id', 'title', 'completed'];

    protected $casts = [
        'completed' => 'boolean',
    ];

    // Relationship: a subtask belongs to a task
    public function task()
    {
        return $this->belongsTo(Task::class);
    }
}
