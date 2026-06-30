@if ($errors->any())
    <div class="alert alert-error">
        <strong>Popraw poniższe błędy:</strong>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="form-field">
    <label for="title">Tytuł *</label>
    <input type="text" name="title" id="title"
           value="{{ old('title', $note->title ?? '') }}" required>
</div>

<div class="form-field">
    <label for="subject">Przedmiot *</label>
    <input type="text" name="subject" id="subject"
           value="{{ old('subject', $note->subject ?? '') }}"
           placeholder="np. Matematyka" required>
</div>

<div class="form-field">
    <label for="content">Treść</label>
    <textarea name="content" id="content" rows="5"
              placeholder="Opis notatki...">{{ old('content', $note->content ?? '') }}</textarea>
</div>

<div class="form-row">
    <div class="form-field">
        <label for="priority">Priorytet *</label>
        <select name="priority" id="priority" required>
            @php $selectedPriority = old('priority', $note->priority ?? 'sredni'); @endphp
            <option value="niski"  @selected($selectedPriority === 'niski')>Niski</option>
            <option value="sredni" @selected($selectedPriority === 'sredni')>Średni</option>
            <option value="wysoki" @selected($selectedPriority === 'wysoki')>Wysoki</option>
        </select>
    </div>

    <div class="form-field">
        <label for="status">Status *</label>
        <select name="status" id="status" required>
            @php $selectedStatus = old('status', $note->status ?? 'aktywna'); @endphp
            <option value="aktywna"    @selected($selectedStatus === 'aktywna')>Aktywna</option>
            <option value="zakonczona" @selected($selectedStatus === 'zakonczona')>Zakończona</option>
        </select>
    </div>

    <div class="form-field">
        <label for="due_date">Termin</label>
        <input type="date" name="due_date" id="due_date"
               value="{{ old('due_date', isset($note->due_date) ? $note->due_date->format('Y-m-d') : '') }}">
    </div>
</div>

@if (isset($note) && $note->attachments->isNotEmpty())
    <div class="form-field">
        <label>Wgrane pliki</label>
        <ul class="attachment-list">
            @foreach ($note->attachments as $attachment)
                <li class="attachment-item">
                    <a href="{{ route('attachments.download', $attachment) }}" class="attachment-name">
                        📎 {{ $attachment->original_name }}
                    </a>
                    <span class="attachment-size">({{ $attachment->humanSize() }})</span>
                    <button type="submit"
                            form="delete-attachment-{{ $attachment->id }}"
                            class="btn btn-danger btn-sm"
                            onclick="return confirm('Usunąć ten plik?');">Usuń</button>
                </li>
            @endforeach
        </ul>
    </div>
@endif

<div class="form-field">
    <label for="attachments">Dodaj pliki (max 10 MB każdy)</label>
    <input type="file" name="attachments[]" id="attachments" multiple>
    <small class="field-hint">Dozwolone: pdf, doc(x), xls(x), ppt(x), txt, jpg, png, gif, zip, rar.</small>
</div>
