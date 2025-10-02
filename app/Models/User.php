<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'status',
        'last_seen',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_seen' => 'datetime',
        ];
    }

    // Chat Messages relationship
    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    // Check if user is online
    public function getIsOnlineAttribute(): bool
    {
        return $this->status === 'online' 
            && $this->last_seen 
            && $this->last_seen->gt(now()->subMinutes(5));
    }

    // Set user online
    public function setOnline(): void
    {
        $this->status = 'online';
        $this->last_seen = now();
        $this->save();
    }

    // Set user offline
    public function setOffline(): void
    {
        $this->status = 'offline';
        $this->last_seen = now();
        $this->save();
    }

    // Get human readable last seen
    public function getLastSeenHumanAttribute(): string
    {
        return $this->last_seen 
            ? $this->last_seen->diffForHumans() 
            : 'Hech qachon';
    }

    // Update last_seen timestamp
    public function updateLastSeen(): void
    {
        $this->last_seen = now();
        $this->save();
    }
}