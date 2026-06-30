@extends('layouts.app')

@section('title', 'Dodaj notatkę')

@section('content')
    <div class="page-header">
        <h1>Dodaj nową notatkę</h1>
        <a href="{{ route('notes.index') }}" class="btn btn-secondary">← Powrót do listy</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('notes.store') }}" enctype="multipart/form-data">
            @csrf
            @include('notes._form')

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Zapisz notatkę</button>
                <a href="{{ route('notes.index') }}" class="btn btn-secondary">Anuluj</a>
            </div>
        </form>
    </div>
@endsection
