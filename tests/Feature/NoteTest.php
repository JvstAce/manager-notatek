<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoteTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->student = User::factory()->create();
        $this->actingAs($this->student);
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'title'    => 'Kolokwium z Algebry',
            'subject'  => 'Matematyka',
            'content'  => 'Powtórzyć macierze i wyznaczniki.',
            'priority' => 'wysoki',
            'due_date' => '2026-07-10',
            'status'   => 'aktywna',
        ], $overrides);
    }

    public function test_strona_glowna_przekierowuje_na_liste_notatek(): void
    {
        $this->get('/')->assertRedirect(route('notes.index'));
    }

    public function test_notatka_jest_przypisana_do_zalogowanego_studenta(): void
    {
        $this->post(route('notes.store'), $this->validData());

        $this->assertDatabaseHas('notes', ['title' => 'Kolokwium z Algebry', 'user_id' => $this->student->id]);
    }

    public function test_lista_notatek_wyswietla_sie(): void
    {
        $this->student->notes()->create($this->validData(['title' => 'Notatka testowa']));

        $this->get(route('notes.index'))
            ->assertStatus(200)
            ->assertSee('Notatka testowa');
    }

    public function test_mozna_dodac_notatke(): void
    {
        $response = $this->post(route('notes.store'), $this->validData());

        $response->assertRedirect(route('notes.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('notes', [
            'title'    => 'Kolokwium z Algebry',
            'subject'  => 'Matematyka',
            'priority' => 'wysoki',
            'status'   => 'aktywna',
        ]);
    }

    public function test_walidacja_odrzuca_pusty_tytul_i_przedmiot(): void
    {
        $response = $this->post(route('notes.store'), $this->validData([
            'title'   => '',
            'subject' => '',
        ]));

        $response->assertSessionHasErrors(['title', 'subject']);
        $this->assertDatabaseCount('notes', 0);
    }

    public function test_walidacja_odrzuca_bledny_priorytet(): void
    {
        $response = $this->post(route('notes.store'), $this->validData([
            'priority' => 'krytyczny',
        ]));

        $response->assertSessionHasErrors(['priority']);
        $this->assertDatabaseCount('notes', 0);
    }

    public function test_mozna_zobaczyc_szczegoly_notatki(): void
    {
        $note = $this->student->notes()->create($this->validData(['title' => 'Szczegolowa notatka']));

        $this->get(route('notes.show', $note))
            ->assertStatus(200)
            ->assertSee('Szczegolowa notatka')
            ->assertSee('Matematyka');
    }

    public function test_mozna_zaktualizowac_notatke(): void
    {
        $note = $this->student->notes()->create($this->validData());

        $response = $this->put(route('notes.update', $note), $this->validData([
            'title'    => 'Zmieniony tytul',
            'priority' => 'niski',
        ]));

        $response->assertRedirect(route('notes.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('notes', [
            'id'       => $note->id,
            'title'    => 'Zmieniony tytul',
            'priority' => 'niski',
        ]);
    }

    public function test_mozna_usunac_notatke(): void
    {
        $note = $this->student->notes()->create($this->validData());

        $response = $this->delete(route('notes.destroy', $note));

        $response->assertRedirect(route('notes.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('notes', ['id' => $note->id]);
    }

    public function test_wyszukiwanie_po_tytule_filtruje_wyniki(): void
    {
        $this->student->notes()->create($this->validData(['title' => 'Algebra liniowa']));
        $this->student->notes()->create($this->validData(['title' => 'Programowanie w PHP']));

        $this->get(route('notes.index', ['search' => 'Algebra']))
            ->assertStatus(200)
            ->assertSee('Algebra liniowa')
            ->assertDontSee('Programowanie w PHP');
    }

    public function test_filtrowanie_po_przedmiocie_filtruje_wyniki(): void
    {
        $this->student->notes()->create($this->validData(['title' => 'Notatka mat', 'subject' => 'Matematyka']));
        $this->student->notes()->create($this->validData(['title' => 'Notatka fiz', 'subject' => 'Fizyka']));

        $this->get(route('notes.index', ['subject' => 'Fizyka']))
            ->assertStatus(200)
            ->assertSee('Notatka fiz')
            ->assertDontSee('Notatka mat');
    }
}
