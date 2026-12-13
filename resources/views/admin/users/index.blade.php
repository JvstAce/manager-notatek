@extends('layouts.app')

@section('title', 'Konta użytkowników')

@section('content')
    <div class="page-header">
        <h1>Konta użytkowników</h1>
    </div>

    @if ($errors->any())
        <div class="alert alert-error">{{ $errors->first() }}</div>
    @endif

    <form method="GET" action="{{ route('admin.users.index') }}" class="filter-form">
        <div class="filter-row">
            <div class="filter-field">
                <label for="email">Szukaj po adresie e-mail</label>
                <input type="text" name="email" id="email" value="{{ request('email') }}" placeholder="np. anna@">
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Szukaj</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Wyczyść</a>
            </div>
        </div>
    </form>

    <div class="table-wrapper">
        <table class="notes-table">
            <thead>
                <tr>
                    <th>E-mail</th>
                    <th>Imię</th>
                    <th>Rola</th>
                    <th>Notatek</th>
                    <th>Status konta</th>
                    <th class="text-right">Akcje</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->isAdmin() ? 'Administrator' : 'Student' }}</td>
                        <td>{{ $user->notes_count }}</td>
                        <td>
                            @if ($user->activeBlock)
                                <span class="badge badge-high">Zablokowane</span>
                                <div class="field-hint">od {{ $user->activeBlock->blocked_at->format('d.m.Y H:i') }}: {{ $user->activeBlock->reason }}</div>
                            @else
                                <span class="badge badge-low">Aktywne</span>
                            @endif
                        </td>
                        <td class="text-right actions-cell">
                            @if ($user->isStudent())
                                @if ($user->activeBlock)
                                    <form method="POST" action="{{ route('admin.users.unblock', $user) }}" class="inline-form"
                                          onsubmit="return confirm('Odblokować konto {{ $user->email }}?');">
                                        @csrf
                                        <button type="submit" class="btn btn-info btn-sm">Odblokuj</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.users.block', $user) }}" class="block-form">
                                        @csrf
                                        <input type="text" name="reason" maxlength="500" required placeholder="Powód blokady" aria-label="Powód blokady konta {{ $user->email }}">
                                        <button type="submit" class="btn btn-danger btn-sm">Zablokuj</button>
                                    </form>
                                @endif
                            @else
                                <span class="field-hint">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Brak kont spełniających kryteria.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="list-footer">
        <p class="results-count">Liczba kont: {{ $users->total() }}</p>
        {{ $users->links() }}
    </div>
@endsection
