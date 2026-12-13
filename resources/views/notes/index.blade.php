@extends('layouts.app')

@section('title', 'Lista notatek')

@section('content')
    <div class="page-header">
        <h1>Twoje notatki</h1>
        <a href="{{ route('notes.create') }}" class="btn btn-primary">+ Dodaj notatkę</a>
    </div>

    <form method="GET" action="{{ route('notes.index') }}" class="filter-form">
        <div class="filter-row">
            <div class="filter-field">
                <label for="search">Szukaj po tytule</label>
                <input type="text" name="search" id="search"
                       value="{{ request('search') }}" placeholder="np. kolokwium">
            </div>

            <div class="filter-field">
                <label for="subject">Przedmiot</label>
                <select name="subject" id="subject">
                    <option value="">— wszystkie —</option>
                    @foreach ($subjects as $subj)
                        <option value="{{ $subj }}" @selected(request('subject') === $subj)>
                            {{ $subj }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field">
                <label for="priority">Priorytet</label>
                <select name="priority" id="priority">
                    <option value="">— wszystkie —</option>
                    <option value="niski"  @selected(request('priority') === 'niski')>Niski</option>
                    <option value="sredni" @selected(request('priority') === 'sredni')>Średni</option>
                    <option value="wysoki" @selected(request('priority') === 'wysoki')>Wysoki</option>
                </select>
            </div>

            <div class="filter-field">
                <label for="status">Status</label>
                <select name="status" id="status">
                    <option value="">— wszystkie —</option>
                    <option value="aktywna"    @selected(request('status') === 'aktywna')>Aktywna</option>
                    <option value="zakonczona" @selected(request('status') === 'zakonczona')>Zakończona</option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Filtruj</button>
                <a href="{{ route('notes.index') }}" class="btn btn-secondary">Wyczyść</a>
            </div>
        </div>
    </form>

    @if ($notes->isEmpty())
        <div class="empty-state">
            <p>Brak notatek do wyświetlenia.</p>
            <a href="{{ route('notes.create') }}" class="btn btn-primary">Dodaj pierwszą notatkę</a>
        </div>
    @else
        <div class="table-wrapper">
            <table class="notes-table">
                <thead>
                    <tr>
                        <th>Tytuł</th>
                        <th>Przedmiot</th>
                        <th>Priorytet</th>
                        <th>Termin</th>
                        <th>Status</th>
                        <th class="text-right">Akcje</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($notes as $note)
                        <tr>
                            <td>
                                {{ $note->title }}
                                @if ($note->attachments_count > 0)
                                    <span class="attachment-badge" title="Liczba załączników">📎 {{ $note->attachments_count }}</span>
                                @endif
                            </td>
                            <td>{{ $note->subject }}</td>
                            <td><span class="{{ $note->priorityBadgeClass() }}">{{ $note->priorityLabel() }}</span></td>
                            <td>{{ $note->due_date ? $note->due_date->format('d.m.Y') : '—' }}</td>
                            <td><span class="{{ $note->statusBadgeClass() }}">{{ $note->statusLabel() }}</span></td>
                            <td class="text-right actions-cell">
                                <a href="{{ route('notes.show', $note) }}" class="btn btn-info btn-sm">Szczegóły</a>
                                <a href="{{ route('notes.edit', $note) }}" class="btn btn-warning btn-sm">Edytuj</a>
                                <form method="POST" action="{{ route('notes.destroy', $note) }}"
                                      class="inline-form"
                                      onsubmit="return confirm('Czy na pewno usunąć tę notatkę?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Usuń</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="list-footer">
            <p class="results-count">Liczba notatek: {{ $notes->total() }} (strona {{ $notes->currentPage() }} z {{ $notes->lastPage() }})</p>
            {{ $notes->links() }}
        </div>
    @endif
@endsection
