<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Komendy wdrożeniowe i utrzymaniowe (Część 3, rozdz. 6–7). */
class ConsoleCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_tworzenie_administratora(): void
    {
        $this->artisan('user:create-admin', ['email' => 'Szef@Example.com'])
            ->expectsQuestion('Hasło administratora (min. 12 znaków)', 'BardzoTajne123!')
            ->expectsQuestion('Powtórz hasło', 'BardzoTajne123!')
            ->assertSuccessful();

        $this->assertTrue(User::where('email', 'szef@example.com')->firstOrFail()->isAdmin());
    }

    public function test_tworzenie_administratora_odrzuca_krotkie_haslo(): void
    {
        $this->artisan('user:create-admin', ['email' => 'szef@example.com'])
            ->expectsQuestion('Hasło administratora (min. 12 znaków)', 'krotkie')
            ->expectsQuestion('Powtórz hasło', 'krotkie')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_przypisanie_notatek_z_wersji_1_0_do_studenta(): void
    {
        $student = User::factory()->create(['email' => 'kasia@example.com']);
        Note::factory()->count(3)->create(['user_id' => null]);

        $this->artisan('notes:assign-owner', ['email' => 'kasia@example.com'])->assertSuccessful();

        $this->assertSame(3, $student->notes()->count());
    }

    public function test_przeniesienie_zalacznikow_na_dysk_prywatny(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $note = Note::factory()->create();
        Storage::disk('public')->put('attachments/abc.pdf', 'PDF');
        $note->attachments()->create(['original_name' => 'a.pdf', 'path' => 'attachments/abc.pdf', 'mime_type' => 'application/pdf', 'size' => 3]);

        $this->artisan('attachments:move-to-private')->assertSuccessful();
        $this->artisan('attachments:move-to-private')->assertSuccessful(); // idempotentnie

        Storage::disk('local')->assertExists('attachments/abc.pdf');
        Storage::disk('public')->assertMissing('attachments/abc.pdf');
    }

    public function test_czyszczenie_logu_audytowego_starszego_niz_12_miesiecy(): void
    {
        AuditLog::forceCreate(['event' => 'auth.logout', 'ip_address' => '127.0.0.1', 'created_at' => now()->subMonths(13)]);
        AuditLog::forceCreate(['event' => 'auth.logout', 'ip_address' => '127.0.0.1', 'created_at' => now()->subMonths(2)]);

        $this->artisan('audit:prune')->assertSuccessful();

        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_seeder_tworzy_konta_demo(): void
    {
        $this->seed();

        $this->assertTrue(User::where('email', 'admin@example.com')->firstOrFail()->isAdmin());
        $this->assertSame(4, User::where('email', 'kasia@example.com')->firstOrFail()->notes()->count());
    }
}
