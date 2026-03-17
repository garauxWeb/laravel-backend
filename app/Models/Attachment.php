<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'task_id',
        'user_id',
        'original_filename',
        'stored_filename',
        'mime_type',
        'size',
        'path'
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    // Relationship: an attachment belongs to a task
    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    // Relationship: an attachment belongs to a user
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Accessor: returns the public URL to access the file
    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->path);
    }

    // Accessor: formatted file size (e.g. "1.5 MB")
    public function getFormattedSizeAttribute(): string
    {
        $bytes = $this->size;

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }

        return $bytes . ' B';
    }
}
