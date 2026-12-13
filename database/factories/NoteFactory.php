<?php

namespace Database\Factories;

use App\Models\Note;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Note>
 */
class NoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'subject' => fake()->randomElement(['Matematyka', 'Fizyka', 'Programowanie', 'Bazy danych']),
            'content' => fake()->sentence(10),
            'priority' => fake()->randomElement(['niski', 'sredni', 'wysoki']),
            'due_date' => now()->addDays(fake()->numberBetween(1, 60))->toDateString(),
            'status' => 'aktywna',
        ];
    }
}
