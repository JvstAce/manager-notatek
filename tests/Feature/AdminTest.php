<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** RF-16 – blokowanie i odblokowywanie kont przez administratora. */
class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create(['email' => 'admin@example.com']);
        $this->student = User::factory()->create(['email' => 'michal@example.com']);
    }

    public function test_administrator_widzi_liste_kont_bez_tresci_notatek(): void
    {
        $this->student->notes()->create(['title' => 'Tajna notatka', 'subject' => 'X', 'priority' => 'niski', 'status' => 'aktywna']);

        $this->actingAs($this->admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('michal@example.com')
            ->assertDontSee('Tajna notatka');
    }

    public function test_logowanie_administratora_prowadzi_do_panelu_kont(): void
    {
        $this->post(route('login'), ['email' => 'admin@example.com', 'password' => 'Haslo123!'])
            ->assertRedirect(route('admin.users.index'));
    }

    public function test_blokada_wymaga_powodu(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.block', $this->student), ['reason' => ''])
            ->assertSessionHasErrors(['reason' => 'Podaj powód blokady.']);

        $this->assertDatabaseCount('account_blocks', 0);
    }

    public function test_blokada_konta_wylogowuje_uzytkownika_i_zapisuje_audyt(): void
    {
        // aktywna sesja studenta w tabeli sessions
        DB::table('sessions')->insert(['id' => 'sesja-studenta', 'user_id' => $this->student->id, 'payload' => '', 'last_activity' => time()]);
        config(['session.driver' => 'database']);

        $this->actingAs($this->admin)->post(route('admin.users.block', $this->student), ['reason' => 'Wgrywanie niedozwolonych plików'])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Konto michal@example.com zostało zablokowane.');

        $this->assertTrue($this->student->fresh()->isBlocked());
        $this->assertDatabaseMissing('sessions', ['user_id' => $this->student->id]);
        $this->assertDatabaseHas('account_blocks', ['user_id' => $this->student->id, 'blocked_by' => $this->admin->id, 'reason' => 'Wgrywanie niedozwolonych plików']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'admin.user_blocked', 'user_id' => $this->admin->id, 'subject_id' => $this->student->id]);

        // student, który był w trakcie pracy, przy kolejnym żądaniu zostaje wylogowany (account.active)
        $this->actingAs($this->student)->get(route('notes.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Konto zostało zablokowane.']);
        $this->assertGuest();
    }

    public function test_nie_mozna_zablokowac_wlasnego_konta_ani_administratora_ani_dwa_razy(): void
    {
        $other = User::factory()->admin()->create();

        $this->actingAs($this->admin)->post(route('admin.users.block', $this->admin), ['reason' => 'test'])
            ->assertSessionHasErrors(['reason' => 'Nie możesz zablokować własnego konta.']);
        $this->post(route('admin.users.block', $other), ['reason' => 'test'])
            ->assertSessionHasErrors(['reason' => 'Nie można blokować kont administratorów.']);

        $this->post(route('admin.users.block', $this->student), ['reason' => 'pierwsza']);
        $this->post(route('admin.users.block', $this->student), ['reason' => 'druga'])
            ->assertSessionHasErrors(['reason' => 'Konto jest już zablokowane.']);

        $this->assertDatabaseCount('account_blocks', 1);
    }

    public function test_odblokowanie_przywraca_dostep(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.block', $this->student), ['reason' => 'pomyłka']);
        $this->post(route('admin.users.unblock', $this->student))->assertRedirect(route('admin.users.index'));
        auth()->logout();

        $this->assertFalse($this->student->fresh()->isBlocked());
        $this->assertDatabaseHas('audit_logs', ['event' => 'admin.user_unblocked']);

        $this->post(route('login'), ['email' => 'michal@example.com', 'password' => 'Haslo123!'])
            ->assertRedirect(route('notes.index'));
    }

    public function test_blokada_nieistniejacego_konta_zwraca_404(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.block', 999999), ['reason' => 'x'])->assertNotFound();
    }
}
