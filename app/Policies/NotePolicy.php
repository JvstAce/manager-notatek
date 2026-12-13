<?php

namespace App\Policies;

use App\Models\Note;
use App\Models\User;

/**
 * Dostęp do notatek (RNF-03). W wersji 1.1 wyłącznie właściciel;
 * w wersji 2.0 metoda view uwzględni odbiorców udostępnienia (RF-14, tabela note_shares).
 */
class NotePolicy
{
    public function view(User $user, Note $note): bool
    {
        return $this->owns($user, $note);
    }

    public function update(User $user, Note $note): bool
    {
        return $this->owns($user, $note);
    }

    public function delete(User $user, Note $note): bool
    {
        return $this->owns($user, $note);
    }

    private function owns(User $user, Note $note): bool
    {
        return $user->isStudent() && $note->user_id !== null && $note->user_id === $user->id;
    }
}
