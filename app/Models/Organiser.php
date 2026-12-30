<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\URL;

class Organiser extends Model
{
    use HasFactory, Notifiable;

    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function events()
    {
        return $this->hasManyThrough(Event::class, User::class);
    }

    /** Documents are owned by the organiser's user account. */
    public function documents()
    {
        return $this->hasMany(Document::class, 'user_id', 'user_id');
    }

    /** Signed link emailed to the organiser. It is the only proof that they own the address. */
    public function activationUrl(): string
    {
        return url($this->signedActivationPath('account.activate'));
    }

    /** Signature is relative, so it still verifies behind a proxy or on another host name. */
    public function signedActivationPath(string $route): string
    {
        return URL::signedRoute($route, ['account' => $this->id, 'email' => sha1($this->email)], absolute: false);
    }

    /** A link works once: an organiser who already has an account signs in or resets the password instead. */
    public function canBeActivated(): bool
    {
        return match ($this->status ?? 'pending') {
            'pending' => true,
            'activated' => ! User::where('email', $this->email)->exists(),
            default => false,
        };
    }
}
