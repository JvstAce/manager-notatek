<?php

namespace App\Console\Commands;

use App\Models\Note;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Migracja danych 1.0 → 1.1: przypisuje notatki bez właściciela do wskazanego konta studenta.
 */
class AssignNotesOwner extends Command
{
    protected $signature = 'notes:assign-owner {email : E-mail konta studenta, które przejmie notatki}';

    protected $description = 'Przypisuje notatki bez właściciela (dane z wersji 1.0) do wskazanego studenta';

    public function handle(): int
    {
        $user = User::where('email', mb_strtolower(trim($this->argument('email'))))->first();

        if (! $user || ! $user->isStudent()) {
            $this->error('Nie znaleziono konta studenta o podanym adresie.');

            return self::FAILURE;
        }

        $count = Note::whereNull('user_id')->update(['user_id' => $user->id]);
        $this->info("Przypisano notatki do {$user->email}. Liczba notatek: {$count}.");

        return self::SUCCESS;
    }
}
