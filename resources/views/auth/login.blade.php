@extends('layouts.app')

@section('title', 'Logowanie')

@section('content')
    <div class="auth-card card">
        <h1>Zaloguj się</h1>

        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="form-field">
                <label for="email">E-mail</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>
            <div class="form-field">
                <label for="password">Hasło</label>
                <input type="password" name="password" id="password" required autocomplete="current-password">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-block">Zaloguj</button>
            </div>
        </form>

        <p class="auth-switch">Nie masz konta? <a href="{{ route('register') }}">Zarejestruj się</a></p>
    </div>
@endsection
