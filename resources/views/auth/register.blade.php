@extends('layouts.app')

@section('title', 'Rejestracja')

@section('content')
    <div class="auth-card card">
        <h1>Załóż konto</h1>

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

        <form method="POST" action="{{ route('register') }}">
            @csrf
            <div class="form-field">
                <label for="name">Imię *</label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" required maxlength="100" autocomplete="given-name">
            </div>
            <div class="form-field">
                <label for="email">E-mail *</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autocomplete="email">
            </div>
            <div class="form-field">
                <label for="password">Hasło * (min. 8 znaków)</label>
                <input type="password" name="password" id="password" required minlength="8" autocomplete="new-password">
            </div>
            <div class="form-field">
                <label for="password_confirmation">Powtórz hasło *</label>
                <input type="password" name="password_confirmation" id="password_confirmation" required autocomplete="new-password">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-block">Załóż konto</button>
            </div>
        </form>

        <p class="auth-switch">Masz już konto? <a href="{{ route('login') }}">Zaloguj się</a></p>
    </div>
@endsection
