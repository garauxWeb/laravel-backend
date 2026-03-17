<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;
    use HasPushSubscriptions;
    use TwoFactorAuthenticatable;

    protected $fillable = [
        'name',
        'role',
        'lang',
        'email',
        'password',
        'image',
        'last_seen',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = ['image_url', 'is_online'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'last_seen'         => 'datetime',
        ];
    }

    // ==================== RELATIONSHIPS ====================

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    // ==================== ACCESSORS ====================

    // Accessor: returns the full URL of the user's profile image
    public function getImageUrlAttribute(): ?string
    {
        if ($this->image) {
            return config('app.url') . '/storage/' . $this->image;
        }

        return null;
    }

    // Accessor: returns true if the user was active in the last 5 minutes
    public function getIsOnlineAttribute(): bool
    {
        return $this->last_seen && $this->last_seen->diffInMinutes(now()) < 5;
    }
}
