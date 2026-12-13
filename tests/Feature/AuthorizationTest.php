<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** RNF-03, RNF-04 – izolacja danych i role. */
class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $intruder;
    private Note $note;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->owner = User::factory()->create();
        $this->intruder = User::factory()->create();

        $this->actingAs($this->owner)->post(route('notes.store'), [
            'title' => 'Prywatna notatka Kasi', 'subject' => 'Fizyka', 'priority' => 'sredni', 'status' => 'aktywna',
            'attachments' => [UploadedFile::fake()->create('lab2.pdf', 40, 'application/pdf')],
        ]);
        $this->note = Note::firstOrFail();
        auth()->logout();
    }

    public function test_lista_pokazuje_tylko_wlasne_notatki(): void
    {
        $this->intruder->notes()->create(['title' => 'Notatka Michała', 'subject' => 'Fizyka', 'priority' => 'niski', 'status' => 'aktywna']);

        $this->actingAs($this->intruder)->get(route('notes.index'))
            ->assertOk()
            ->assertSee('Notatka Michała')
            ->assertDontSee('Prywatna notatka Kasi');
    }

    public function test_inny_student_dostaje_403_dla_cudzej_notatki(): void
    {
        $this->actingAs($this->intruder);

        $this->get(route('notes.show', $this->note))->assertForbidden();
        $this->get(route('notes.edit', $this->note))->assertForbidden();
        $this->put(route('notes.update', $this->note), [
            'title' => 'Przejęta', 'subject' => 'X', 'priority' => 'niski', 'status' => 'aktywna',
        ])->assertForbidden();
        $this->delete(route('notes.destroy', $this->note))->assertForbidden();

        $this->assertDatabaseHas('notes', ['id' => $this->note->id, 'title' => 'Prywatna notatka Kasi']);
        $this->assertSame(4, \App\Models\AuditLog::where('event', 'access.denied')->where('user_id', $this->intruder->id)->count());
    }

    public function test_inny_student_dostaje_403_dla_cudzego_zalacznika(): void
    {
        $attachment = $this->note->attachments()->first();

        $this->actingAs($this->intruder);
        $this->get(route('attachments.download', $attachment))->assertForbidden();
        $this->delete(route('attachments.destroy', $attachment))->assertForbidden();

        Storage::disk('local')->assertExists($attachment->path);
        $this->assertDatabaseHas('audit_logs', ['event' => 'access.denied', 'subject_type' => 'attachment', 'subject_id' => $attachment->id]);
    }

    public function test_zalacznik_jest_na_prywatnym_dysku_bez_publicznego_adresu(): void
    {
        $attachment = $this->note->attachments()->first();

        Storage::disk('local')->assertExists($attachment->path);
        $this->assertMatchesRegularExpression('#^attachments/[A-Za-z0-9]{40}\.pdf$#', $attachment->path);
        $this->assertNotSame('lab2.pdf', basename($attachment->path));

        // Brak dostępu bez logowania – przekierowanie na logowanie, a nie plik.
        $this->get(route('attachments.download', $attachment))->assertRedirect(route('login'));
    }

    public function test_nieistniejaca_notatka_zwraca_404(): void
    {
        $this->actingAs($this->owner)->get(route('notes.show', 999999))->assertNotFound();
    }

    public function test_administrator_nie_ma_dostepu_do_notatek(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);
        $this->get(route('notes.index'))->assertForbidden();
        $this->get(route('notes.show', $this->note))->assertForbidden();
        $this->get(route('attachments.download', $this->note->attachments()->first()))->assertForbidden();
    }

    public function test_student_nie_ma_dostepu_do_panelu_administratora(): void
    {
        $this->actingAs($this->owner)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->owner)->post(route('admin.users.block', $this->intruder), ['reason' => 'x'])->assertForbidden();

        $this->assertFalse($this->intruder->fresh()->isBlocked());
    }
}
