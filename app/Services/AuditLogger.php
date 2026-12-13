<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Zapis zdarzeń bezpieczeństwa (INT-06, Część 2). Nigdy nie zapisuje haseł,
 * treści notatek ani zawartości plików.
 */
class AuditLogger
{
    public function log(string $event, ?User $user = null, ?Model $subject = null, array $details = []): void
    {
        AuditLog::create([
            'user_id' => $user?->id,
            'event' => $event,
            'subject_type' => $subject ? strtolower(class_basename($subject)) : null,
            'subject_id' => $subject?->getKey(),
            'ip_address' => app()->runningInConsole() && ! app()->runningUnitTests()
                ? '127.0.0.1'
                : (request()->ip() ?? '127.0.0.1'),
            'details' => $details ?: null,
        ]);
    }
}
