@extends('layouts.app')

@section('title', 'Edytuj notatkę')

@section('content')
    <div class="page-header">
        <h1>Edytuj notatkę</h1>
        <a href="{{ route('notes.index') }}" class="btn btn-secondary">← Powrót do listy</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('notes.update', $note) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('notes._form')

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Zapisz zmiany</button>
                <a href="{{ route('notes.index') }}" class="btn btn-secondary">Anuluj</a>
            </div>
        </form>
    </div>

    @foreach ($note->attachments as $attachment)
        <form id="delete-attachment-{{ $attachment->id }}"
              method="POST"
              action="{{ route('attachments.destroy', $attachment) }}"
              class="hidden-form">
            @csrf
            @method('DELETE')
        </form>
    @endforeach
@endsection
