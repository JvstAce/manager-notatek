<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;

/**
 * Dane przykładowe dla środowiska deweloperskiego i testowego.
 * Hasła są publicznie znane – seeder odmawia działania w środowisku produkcyjnym.
 * W produkcji administratora tworzy się komendą: php artisan user:create-admin <email>
 */
class DatabaseSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'Haslo123!';

    public function run(): void
    {
        if (App::environment('production')) {
            $this->command?->error('DatabaseSeeder nie może być uruchomiony w produkcji (znane hasła kont demo).');

            return;
        }

        $admin = new User(['name' => 'Administrator', 'email' => 'admin@example.com', 'password' => self::DEMO_PASSWORD]);
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        $kasia = User::create(['name' => 'Kasia', 'email' => 'kasia@example.com', 'password' => self::DEMO_PASSWORD]);
        $michal = User::create(['name' => 'Michał', 'email' => 'michal@example.com', 'password' => self::DEMO_PASSWORD]);

        foreach ([
            ['Kolokwium z Algebry', 'Matematyka', 'Powtórzyć macierze, wyznaczniki i układy równań.', 'wysoki', now()->addDays(10), 'aktywna'],
            ['Projekt zaliczeniowy z PHP', 'Programowanie', 'Dokończyć aplikację CRUD w Laravelu i wgrać na GitHub.', 'wysoki', now()->addDays(15), 'aktywna'],
            ['Lektura na język angielski', 'Język angielski', 'Przeczytać rozdziały 3-5 i przygotować streszczenie.', 'sredni', now()->addDays(5), 'aktywna'],
            ['Oddane sprawozdanie z fizyki', 'Fizyka', 'Sprawozdanie z laboratorium nr 2 — już oddane.', 'niski', now()->subDays(7), 'zakonczona'],
        ] as [$title, $subject, $content, $priority, $due, $status]) {
            $kasia->notes()->create(compact('title', 'subject', 'content', 'priority', 'status') + ['due_date' => $due->toDateString()]);
        }

        $michal->notes()->create([
            'title' => 'Projekt z baz danych – etap 2', 'subject' => 'Bazy danych',
            'content' => 'Diagram ERD i normalizacja do 3NF.', 'priority' => 'wysoki',
            'due_date' => now()->addDays(3)->toDateString(), 'status' => 'aktywna',
        ]);
    }
}
