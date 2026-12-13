<?php

namespace App\Models;

use Database\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Note extends Model
{
    /** @use HasFactory<NoteFactory> */
    use HasFactory;

    /** user_id celowo poza $fillable – właściciela ustawia wyłącznie relacja $user->notes()->create(). */
    protected $fillable = [
        'title',
        'subject',
        'content',
        'priority',
        'due_date',
        'status',
    ];

    protected $casts = [
        'due_date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class)->latest();
    }

    public function priorityLabel(): string
    {
        return match ($this->priority) {
            'niski'  => 'Niski',
            'sredni' => 'Średni',
            'wysoki' => 'Wysoki',
            default  => ucfirst($this->priority),
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'aktywna'    => 'Aktywna',
            'zakonczona' => 'Zakończona',
            default      => ucfirst($this->status),
        };
    }

    public function priorityBadgeClass(): string
    {
        return match ($this->priority) {
            'niski'  => 'badge badge-low',
            'sredni' => 'badge badge-medium',
            'wysoki' => 'badge badge-high',
            default  => 'badge',
        };
    }

    public function statusBadgeClass(): string
    {
        return $this->status === 'aktywna'
            ? 'badge badge-active'
            : 'badge badge-done';
    }
}
