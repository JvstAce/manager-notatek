<?php

namespace Tests\Feature;

use App\Models\AccountBlock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** RF-01, RF-02, RNF-02 – rejestracja i logowanie. */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function registration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Kasia',
            'email' => 'kasia@example.com',
            'password' => 'Haslo123!',
            'password_confirmation' => 'Haslo123!',
        ], $overrides);
    }

    public function test_gosc_jest_przekierowany_na_logowanie(): void
    {
        $this->get(route('notes.index'))->assertRedirect(route('login'));
        $this->post(route('notes.store'), [])->assertRedirect(route('login'));
    }

    public function test_rejestracja_tworzy_konto_studenta_i_loguje(): void
    {
        $this->post(route('register'), $this->registration(['email' => 'Kasia@Example.com']))
            ->assertRedirect(route('notes.index'));

        $user = User::where('email', 'kasia@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('student', $user->role);
        $this->assertNotSame('Haslo123!', $user->password);
        $this->assertTrue(password_verify('Haslo123!', $user->password));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', ['event' => 'auth.register', 'user_id' => $user->id]);
    }

    public function test_rejestracja_odrzuca_istniejacy_email_i_krotkie_haslo(): void
    {
        User::factory()->create(['email' => 'kasia@example.com']);

        $this->post(route('register'), $this->registration(['email' => 'KASIA@example.com']))
            ->assertSessionHasErrors(['email' => 'Konto z tym adresem e-mail już istnieje.']);

        $this->post(route('register'), $this->registration([
            'email' => 'nowa@example.com', 'password' => 'Abc1234', 'password_confirmation' => 'Abc1234',
        ]))->assertSessionHasErrors(['password' => 'Hasło musi mieć co najmniej 8 znaków.']);

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_logowanie_poprawnymi_danymi(): void
    {
        $user = User::factory()->create(['email' => 'kasia@example.com']);

        $this->post(route('login'), ['email' => 'kasia@example.com', 'password' => 'Haslo123!'])
            ->assertRedirect(route('notes.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', ['event' => 'auth.login_success', 'user_id' => $user->id]);
    }

    public function test_logowanie_blednym_haslem_nie_zdradza_czy_konto_istnieje(): void
    {
        User::factory()->create(['email' => 'kasia@example.com']);

        $this->post(route('login'), ['email' => 'kasia@example.com', 'password' => 'zle-haslo'])
            ->assertSessionHasErrors(['email' => 'Nieprawidłowy e-mail lub hasło.']);
        $this->post(route('login'), ['email' => 'nie.ma@example.com', 'password' => 'zle-haslo'])
            ->assertSessionHasErrors(['email' => 'Nieprawidłowy e-mail lub hasło.']);

        $this->assertGuest();
        $this->assertDatabaseCount('audit_logs', 2);
    }

    public function test_piec_nieudanych_prob_blokuje_logowanie_na_15_minut(): void
    {
        User::factory()->create(['email' => 'kasia@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), ['email' => 'kasia@example.com', 'password' => 'zle-haslo']);
        }

        // 6. próba z POPRAWNYM hasłem jest odrzucona
        $this->post(route('login'), ['email' => 'kasia@example.com', 'password' => 'Haslo123!'])
            ->assertSessionHasErrors(['email' => 'Zbyt wiele prób. Spróbuj ponownie za 15 min.']);
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['event' => 'auth.lockout']);

        // po 15 minutach logowanie znów jest możliwe
        $this->travel(16)->minutes();
        $this->post(route('login'), ['email' => 'kasia@example.com', 'password' => 'Haslo123!'])
            ->assertRedirect(route('notes.index'));
        $this->assertAuthenticated();
    }

    public function test_zablokowane_konto_nie_moze_sie_zalogowac(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['email' => 'kasia@example.com']);
        AccountBlock::create(['user_id' => $user->id, 'blocked_by' => $admin->id, 'reason' => 'Spam', 'blocked_at' => now()]);

        $this->post(route('login'), ['email' => 'kasia@example.com', 'password' => 'Haslo123!'])
            ->assertSessionHasErrors(['email' => 'Konto zostało zablokowane.']);

        $this->assertGuest();
    }

    public function test_wylogowanie(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['event' => 'auth.logout', 'user_id' => $user->id]);
    }

    public function test_zadanie_bez_tokenu_csrf_jest_odrzucane_kodem_419(): void
    {
        // Laravel pomija weryfikację CSRF w środowisku "testing" – na czas testu
        // przełączamy środowisko, aby sprawdzić rzeczywiste zachowanie (RNF-02).
        $this->app['env'] = 'local';

        try {
            $this->post('/login', ['email' => 'kasia@example.com', 'password' => 'x'])->assertStatus(419);
        } finally {
            $this->app['env'] = 'testing';
        }
    }
}
