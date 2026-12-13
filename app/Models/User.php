<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_STUDENT = 'student';
    public const ROLE_ADMIN = 'admin';

    protected $attributes = [
        'role' => self::ROLE_STUDENT,
        'reminders_enabled' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'reminders_enabled' => 'boolean',
        ];
    }

    /** Adres e-mail zawsze zapisywany małymi literami (unikalność bez względu na wielkość liter). */
    public function setEmailAttribute(string $value): void
    {
        $this->attributes['email'] = mb_strtolower(trim($value));
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(AccountBlock::class);
    }

    public function activeBlock(): HasOne
    {
        return $this->hasOne(AccountBlock::class)->whereNull('unblocked_at')->latestOfMany('blocked_at');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isStudent(): bool
    {
        return $this->role === self::ROLE_STUDENT;
    }

    public function isBlocked(): bool
    {
        return $this->blocks()->whereNull('unblocked_at')->exists();
    }
}
