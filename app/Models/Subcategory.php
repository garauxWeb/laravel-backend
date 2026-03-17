<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Subcategory extends Model
{
    use HasFactory;

    protected $fillable = ['category_id', 'user_id', 'name', 'archived'];

    protected $casts = [
        'archived' => 'boolean',
    ];

    /**
     * A subcategory belongs to a category.
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * A subcategory belongs to a user.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * A subcategory has many tasks.
     */
    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Scope: only active (non-archived) subcategories.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('archived', false);
    }

    /**
     * Scope: only archived subcategories.
     */
    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('archived', true);
    }
}
