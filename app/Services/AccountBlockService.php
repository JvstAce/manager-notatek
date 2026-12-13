<?php

namespace App\Services;

use App\Models\AccountBlock;
use App\Models\User;
use App\Support\AuditEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Blokowanie i odblokowywanie kont (RF-16). Reguły: tylko konta studentów,
 * nigdy własne konto, co najwyżej jedna aktywna blokada (ADR-02).
 */
class AccountBlockService
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function block(User $target, User $admin, string $reason): AccountBlock
    {
        if ($target->is($admin)) {
            throw ValidationException::withMessages(['reason' => 'Nie możesz zablokować własnego konta.']);
        }
        if ($target->isAdmin()) {
            throw ValidationException::withMessages(['reason' => 'Nie można blokować kont administratorów.']);
        }
        if ($target->isBlocked()) {
            throw ValidationException::withMessages(['reason' => 'Konto jest już zablokowane.']);
        }

        return DB::transaction(function () use ($target, $admin, $reason) {
            $block = AccountBlock::create([
                'user_id' => $target->id,
                'blocked_by' => $admin->id,
                'reason' => $reason,
                'blocked_at' => now(),
            ]);

            // Natychmiastowe odebranie dostępu – usunięcie sesji zablokowanego użytkownika (ADR-05).
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $target->id)->delete();
            }

            $this->audit->log(AuditEvent::USER_BLOCKED, $admin, $target, ['reason' => $reason]);

            return $block;
        });
    }

    public function unblock(User $target, User $admin): void
    {
        $block = $target->blocks()->whereNull('unblocked_at')->first();

        if (! $block) {
            throw ValidationException::withMessages(['reason' => 'Konto nie jest zablokowane.']);
        }

        $block->update(['unblocked_by' => $admin->id, 'unblocked_at' => now()]);
        $this->audit->log(AuditEvent::USER_UNBLOCKED, $admin, $target);
    }
}
