<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** RF-04 – RF-06 – lista, paginacja, wyszukiwanie i filtry. */
class NoteListTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->student = User::factory()->create();
        $this->actingAs($this->student);
    }

    public function test_lista_jest_dzielona_na_strony_po_20_od_najnowszej(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            $this->travel(1)->minutes();
            Note::factory()->for($this->student)->create(['title' => sprintf('Notatka %02d', $i)]);
        }

        $this->get(route('notes.index'))
            ->assertOk()
            ->assertSeeInOrder(['Notatka 25', 'Notatka 24'])
            ->assertSee('Notatka 06')
            ->assertDontSee('Notatka 05')
            ->assertSee('Liczba notatek: 25 (strona 1 z 2)');

        $this->get(route('notes.index', ['page' => 2]))
            ->assertSee('Notatka 05')
            ->assertSee('Notatka 01')
            ->assertDontSee('Notatka 06');
    }

    public function test_wyszukiwanie_nie_rozroznia_wielkosci_liter(): void
    {
        Note::factory()->for($this->student)->create(['title' => 'Kolokwium z Algebry']);
        Note::factory()->for($this->student)->create(['title' => 'Projekt PHP']);

        $this->get(route('notes.index', ['search' => 'KOLOKWIUM']))
            ->assertSee('Kolokwium z Algebry')
            ->assertDontSee('Projekt PHP');
    }

    public function test_filtry_priorytetu_i_statusu_lacza_sie_koniunkcja(): void
    {
        Note::factory()->for($this->student)->create(['title' => 'Wysoki aktywny', 'priority' => 'wysoki', 'status' => 'aktywna']);
        Note::factory()->for($this->student)->create(['title' => 'Wysoki zakonczony', 'priority' => 'wysoki', 'status' => 'zakonczona']);
        Note::factory()->for($this->student)->create(['title' => 'Niski aktywny', 'priority' => 'niski', 'status' => 'aktywna']);

        $this->get(route('notes.index', ['priority' => 'wysoki', 'status' => 'aktywna']))
            ->assertSee('Wysoki aktywny')
            ->assertDontSee('Wysoki zakonczony')
            ->assertDontSee('Niski aktywny');
    }

    public function test_wartosc_filtra_spoza_slownika_daje_pusta_liste(): void
    {
        Note::factory()->for($this->student)->create(['title' => 'Cokolwiek']);

        $this->get(route('notes.index', ['priority' => 'pilne']))
            ->assertOk()
            ->assertSee('Brak notatek do wyświetlenia.')
            ->assertDontSee('Cokolwiek');
    }

    public function test_lista_przedmiotow_w_filtrze_zawiera_tylko_wlasne_przedmioty(): void
    {
        Note::factory()->for($this->student)->create(['subject' => 'Fizyka']);
        Note::factory()->for(User::factory())->create(['subject' => 'Chemia cudza']);

        $this->get(route('notes.index'))->assertSee('Fizyka')->assertDontSee('Chemia cudza');
    }

    public function test_zmiana_statusu_jest_zapisywana_w_audycie(): void
    {
        $note = Note::factory()->for($this->student)->create(['status' => 'aktywna']);

        $this->put(route('notes.update', $note), [
            'title' => $note->title, 'subject' => $note->subject, 'priority' => $note->priority, 'status' => 'zakonczona',
        ])->assertRedirect(route('notes.index'));

        $this->assertDatabaseHas('audit_logs', ['event' => 'note.status_changed', 'subject_id' => $note->id]);
    }
}
