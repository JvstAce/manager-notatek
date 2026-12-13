<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachmentTest extends TestCase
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
            'title'    => 'Macierze i całki',
            'subject'  => 'Matematyka',
            'content'  => 'Notatki z algebry.',
            'priority' => 'wysoki',
            'due_date' => '2026-07-10',
            'status'   => 'aktywna',
        ], $overrides);
    }

    public function test_mozna_dodac_notatke_z_zalacznikiem(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->create('notatki.pdf', 120, 'application/pdf');

        $response = $this->post(route('notes.store'), $this->validData([
            'attachments' => [$file],
        ]));

        $response->assertRedirect(route('notes.index'));

        $this->assertDatabaseHas('attachments', [
            'original_name' => 'notatki.pdf',
            'mime_type'     => 'application/pdf',
        ]);

        $attachment = Note::first()->attachments()->first();
        Storage::disk('local')->assertExists($attachment->path);
    }

    public function test_walidacja_odrzuca_plik_o_niedozwolonym_typie(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->create('wirus.exe', 50, 'application/octet-stream');

        $response = $this->post(route('notes.store'), $this->validData([
            'attachments' => [$file],
        ]));

        $response->assertSessionHasErrors('attachments.0');
        $this->assertDatabaseCount('attachments', 0);
    }

    public function test_walidacja_odrzuca_plik_wiekszy_niz_10_mb(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->create('duzy-skan.pdf', 10241, 'application/pdf'); // 10 MB + 1 KB

        $response = $this->post(route('notes.store'), $this->validData(['attachments' => [$file]]));

        $response->assertSessionHasErrors(['attachments.0' => 'Każdy plik może mieć maksymalnie 10 MB.']);
        $this->assertDatabaseCount('notes', 0);
        $this->assertDatabaseCount('attachments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_mozna_pobrac_zalacznik(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->create('moje-notatki.pdf', 80, 'application/pdf');
        $this->post(route('notes.store'), $this->validData(['attachments' => [$file]]));

        $attachment = Note::first()->attachments()->first();

        $response = $this->get(route('attachments.download', $attachment));

        $response->assertStatus(200);
        $response->assertHeader('content-disposition', 'attachment; filename=moje-notatki.pdf');
    }

    public function test_mozna_usunac_zalacznik(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->create('do-usuniecia.pdf', 60, 'application/pdf');
        $this->post(route('notes.store'), $this->validData(['attachments' => [$file]]));

        $attachment = Note::first()->attachments()->first();
        $path = $attachment->path;

        $response = $this->delete(route('attachments.destroy', $attachment));

        $response->assertRedirect(route('notes.edit', $attachment->note_id));
        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_usuniecie_notatki_usuwa_jej_zalaczniki(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->create('zalacznik.pdf', 70, 'application/pdf');
        $this->post(route('notes.store'), $this->validData(['attachments' => [$file]]));

        $note = Note::first();
        $attachment = $note->attachments()->first();
        $path = $attachment->path;

        $this->delete(route('notes.destroy', $note));

        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertMissing($path);
    }
}
