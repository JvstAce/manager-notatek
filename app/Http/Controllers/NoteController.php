<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class NoteController extends Controller
{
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

    private function storeAttachments(Request $request, Note $note): void
    {
        if (! $request->hasFile('attachments')) {
            return;
        }

        foreach ($request->file('attachments') as $file) {
            $path = $file->store('attachments', 'public');

            $note->attachments()->create([
                'original_name' => $file->getClientOriginalName(),
                'path'          => $path,
                'mime_type'     => $file->getClientMimeType(),
                'size'          => $file->getSize(),
            ]);
        }
    }

    private function messages(): array
    {
        return [
            'title.required'    => 'Tytuł jest wymagany.',
            'title.max'         => 'Tytuł może mieć maksymalnie 255 znaków.',
            'subject.required'  => 'Przedmiot jest wymagany.',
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

    public function index(Request $request)
    {
        $query = Note::query();

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->input('search') . '%');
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

        $notes = $query->withCount('attachments')->orderByDesc('created_at')->get();

        $subjects = Note::query()
            ->select('subject')
            ->distinct()
            ->orderBy('subject')
            ->pluck('subject');

        return view('notes.index', compact('notes', 'subjects'));
    }

    public function create()
    {
        return view('notes.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), $this->messages());

        $note = Note::create($data);
        $this->storeAttachments($request, $note);

        return redirect()
            ->route('notes.index')
            ->with('success', 'Notatka została dodana.');
    }

    public function show(Note $note)
    {
        return view('notes.show', compact('note'));
    }

    public function edit(Note $note)
    {
        return view('notes.edit', compact('note'));
    }

    public function update(Request $request, Note $note)
    {
        $data = $request->validate($this->rules(), $this->messages());

        $note->update($data);
        $this->storeAttachments($request, $note);

        return redirect()
            ->route('notes.index')
            ->with('success', 'Notatka została zaktualizowana.');
    }

    public function destroy(Note $note)
    {
        foreach ($note->attachments as $attachment) {
            Storage::disk('public')->delete($attachment->path);
        }

        $note->delete();

        return redirect()
            ->route('notes.index')
            ->with('success', 'Notatka została usunięta.');
    }
}
