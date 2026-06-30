<?php

namespace Database\Seeders;

use App\Models\Note;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $notes = [
            [
                'title'    => 'Kolokwium z Algebry',
                'subject'  => 'Matematyka',
                'content'  => 'Powtórzyć macierze, wyznaczniki i układy równań.',
                'priority' => 'wysoki',
                'due_date' => '2026-07-10',
                'status'   => 'aktywna',
            ],
            [
                'title'    => 'Projekt zaliczeniowy z PHP',
                'subject'  => 'Programowanie',
                'content'  => 'Dokończyć aplikację CRUD w Laravelu i wgrać na GitHub.',
                'priority' => 'wysoki',
                'due_date' => '2026-07-15',
                'status'   => 'aktywna',
            ],
            [
                'title'    => 'Lektura na język angielski',
                'subject'  => 'Język angielski',
                'content'  => 'Przeczytać rozdziały 3-5 i przygotować streszczenie.',
                'priority' => 'sredni',
                'due_date' => '2026-07-05',
                'status'   => 'aktywna',
            ],
            [
                'title'    => 'Oddane sprawozdanie z fizyki',
                'subject'  => 'Fizyka',
                'content'  => 'Sprawozdanie z laboratorium nr 2 — już oddane.',
                'priority' => 'niski',
                'due_date' => '2026-06-20',
                'status'   => 'zakonczona',
            ],
        ];

        foreach ($notes as $note) {
            Note::create($note);
        }
    }
}
