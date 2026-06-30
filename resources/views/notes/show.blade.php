@extends('layouts.app')

@section('title', 'Szczegóły notatki')

@section('content')
    <div class="page-header">
        <h1>Szczegóły notatki</h1>
        <a href="{{ route('notes.index') }}" class="btn btn-secondary">← Powrót do listy</a>
    </div>

    <div class="card">
        <h2 class="note-title">{{ $note->title }}</h2>

        <div class="detail-row">
            <span class="detail-label">Przedmiot:</span>
            <span>{{ $note->subject }}</span>
        </div>

        <div class="detail-row">
            <span class="detail-label">Priorytet:</span>
            <span class="{{ $note->priorityBadgeClass() }}">{{ $note->priorityLabel() }}</span>
        </div>

        <div class="detail-row">
            <span class="detail-label">Status:</span>
            <span class="{{ $note->statusBadgeClass() }}">{{ $note->statusLabel() }}</span>
        </div>

        <div class="detail-row">
            <span class="detail-label">Termin:</span>
            <span>{{ $note->due_date ? $note->due_date->format('d.m.Y') : 'brak' }}</span>
        </div>

        <div class="detail-row">
            <span class="detail-label">Treść:</span>
            <div class="detail-content">{{ $note->content ?: 'brak treści' }}</div>
        </div>

        <div class="detail-row">
            <span class="detail-label">Utworzono:</span>
            <span>{{ $note->created_at->format('d.m.Y H:i') }}</span>
        </div>

        <div class="detail-row">
            <span class="detail-label">Zaktualizowano:</span>
            <span>{{ $note->updated_at->format('d.m.Y H:i') }}</span>
        </div>

        <div class="detail-row">
            <span class="detail-label">Załączniki:</span>
            <div>
                @if ($note->attachments->isEmpty())
                    <span>brak</span>
                @else
                    <ul class="attachment-list">
                        @foreach ($note->attachments as $attachment)
                            <li class="attachment-item">
                                <a href="{{ route('attachments.download', $attachment) }}" class="attachment-name">
                                    📎 {{ $attachment->original_name }}
                                </a>
                                <span class="attachment-size">({{ $attachment->humanSize() }})</span>
                                <a href="{{ route('attachments.download', $attachment) }}" class="btn btn-info btn-sm">Pobierz</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        <div class="form-actions">
            <a href="{{ route('notes.edit', $note) }}" class="btn btn-warning">Edytuj</a>
            <form method="POST" action="{{ route('notes.destroy', $note) }}"
                  class="inline-form"
                  onsubmit="return confirm('Czy na pewno usunąć tę notatkę?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">Usuń</button>
            </form>
        </div>
    </div>
@endsection
