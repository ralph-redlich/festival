<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable, hasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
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
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->hasRole('admin'),
            'organiser' => $this->hasRole('organiser'),
            default => false,
        };
    }

    public function homeUrl(): string
    {
        return match (true) {
            $this->hasRole('admin') => url('/admin'),
            $this->hasRole('attendee') => route('events'),
            default => url('/dashboard'),
        };
    }

    public function organiser()
    {
        return$this->hasOne(Organiser::class);
    }

    public function event()
    {
        return $this->hasMany(Event::class);
    }

    public function attendees()
    {
        return $this->hasManyThrough(Attendee::class, Event::class);
    }
}
