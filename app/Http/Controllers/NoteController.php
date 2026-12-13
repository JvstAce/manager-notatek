<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Services\AuditLogger;
use App\Support\AuditEvent;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * API-06 – API-12: notatki (RF-03 – RF-10). Każde zapytanie jest zawężone
 * do notatek zalogowanego studenta (RNF-03).
 */
class NoteController extends Controller
{
    public const PER_PAGE = 20;

    private function rules(): array
    {
        return [
            'title'         => ['required', 'string', 'max:255'],
            'subject'       => ['required', 'string', 'max:255'],
            'content'       => ['nullable', 'string'],
            'priority'      => ['required', 'in:niski,sredni,wysoki'],
            'due_date'      => ['nullable', 'date'],
            'status'        => ['required', 'in:aktywna,zakonczona'],
            'attachments'   => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png,gif,zip,rar'],
        ];
    }

    private function messages(): array
    {
        return [
            'title.required'    => 'Tytuł jest wymagany.',
            'title.max'         => 'Tytuł może mieć maksymalnie 255 znaków.',
            'subject.required'  => 'Przedmiot jest wymagany.',
            'subject.max'       => 'Przedmiot może mieć maksymalnie 255 znaków.',
            'priority.required' => 'Priorytet jest wymagany.',
            'priority.in'       => 'Wybierz poprawny priorytet.',
            'status.required'   => 'Status jest wymagany.',
            'status.in'         => 'Wybierz poprawny status.',
            'due_date.date'     => 'Termin musi być poprawną datą.',
            'attachments.*.file'  => 'Załącznik musi być plikiem.',
            'attachments.*.max'   => 'Każdy plik może mieć maksymalnie 10 MB.',
            'attachments.*.mimes' => 'Dozwolone formaty: pdf, doc(x), xls(x), ppt(x), txt, jpg, png, gif, zip, rar.',
        ];
    }

    /**
     * Zapis plików w transakcji notatki. Zwraca ścieżki zapisanych plików, aby w razie
     * wycofania transakcji można je było usunąć (Część 2, rozdz. 5.3).
     *
     * @param  array<int, string>  $written
     */
    private function storeAttachments(Request $request, Note $note, array &$written): void
    {
        foreach ((array) $request->file('attachments', []) as $file) {
            /** @var UploadedFile $file */
            $path = $file->store('attachments', AttachmentController::DISK); // 40 losowych znaków + rozszerzenie
            $written[] = $path;

            $note->attachments()->create([
                'original_name' => $file->getClientOriginalName(),
                'path'          => $path,
                'mime_type'     => $file->getMimeType() ?: $file->getClientMimeType(), // typ wykryty z zawartości
                'size'          => $file->getSize(),
            ]);
        }
    }

    private function saveWithFiles(Request $request, callable $save): Note
    {
        $written = [];

        try {
            return DB::transaction(function () use ($request, $save, &$written) {
                $note = $save();
                $this->storeAttachments($request, $note, $written);

                return $note;
            });
        } catch (\Throwable $e) {
            foreach ($written as $path) {
                Storage::disk(AttachmentController::DISK)->delete($path);
            }
            throw $e;
        }
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $query = $user->notes();

        if ($request->filled('search')) {
            // Bez rozróżniania wielkości liter – jednakowo w SQLite i PostgreSQL (Z-03, ADR-02).
            $query->whereRaw('LOWER(title) LIKE ?', ['%'.mb_strtolower($request->input('search')).'%']);
        }
        if ($request->filled('subject')) {
            $query->where('subject', $request->input('subject'));
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->input('priority'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $notes = $query->withCount('attachments')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $subjects = $user->notes()->select('subject')->distinct()->orderBy('subject')->pluck('subject');

        return view('notes.index', compact('notes', 'subjects'));
    }

    public function create()
    {
        return view('notes.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), $this->messages());
        unset($data['attachments']);

        $this->saveWithFiles($request, fn () => $request->user()->notes()->create($data));

        return redirect()
            ->route('notes.index')
            ->with('success', 'Notatka została dodana.');
    }

    public function show(Note $note)
    {
        Gate::authorize('view', $note);

        return view('notes.show', compact('note'));
    }

    public function edit(Note $note)
    {
        Gate::authorize('update', $note);

        return view('notes.edit', compact('note'));
    }

    public function update(Request $request, Note $note, AuditLogger $audit)
    {
        Gate::authorize('update', $note);

        $data = $request->validate($this->rules(), $this->messages());
        unset($data['attachments']);
        $oldStatus = $note->status;

        $this->saveWithFiles($request, function () use ($note, $data) {
            $note->update($data);

            return $note;
        });

        if ($oldStatus !== $note->status) {
            $audit->log(AuditEvent::NOTE_STATUS_CHANGED, $request->user(), $note, [
                'from' => $oldStatus,
                'to' => $note->status,
            ]);
        }

        return redirect()
            ->route('notes.index')
            ->with('success', 'Notatka została zaktualizowana.');
    }

    public function destroy(Request $request, Note $note, AuditLogger $audit)
    {
        Gate::authorize('delete', $note);

        $count = $note->attachments->count();
        foreach ($note->attachments as $attachment) {
            Storage::disk(AttachmentController::DISK)->delete($attachment->path);
        }

        $note->delete();
        $audit->log(AuditEvent::NOTE_DELETED, $request->user(), $note, ['attachments_deleted' => $count]);

        return redirect()
            ->route('notes.index')
            ->with('success', 'Notatka została usunięta.');
    }
}
