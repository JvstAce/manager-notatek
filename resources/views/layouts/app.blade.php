<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Manager Notatek Studenta')</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-inner">
            <a href="{{ url('/') }}" class="navbar-brand">📒 Manager Notatek Studenta</a>
            <div class="navbar-links">
                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.users.index') }}">Konta użytkowników</a>
                    @else
                        <a href="{{ route('notes.index') }}">Moje notatki</a>
                        <a href="{{ route('notes.create') }}" class="btn btn-primary btn-sm">+ Dodaj notatkę</a>
                    @endif
                    <span class="navbar-user">{{ auth()->user()->email }}</span>
                    <form method="POST" action="{{ route('logout') }}" class="inline-form">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Wyloguj</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Zaloguj się</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Załóż konto</a>
                @endauth
            </div>
        </div>
    </nav>

    <main class="container">
        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="footer">
        <p>Manager Notatek Studenta &copy; {{ date('Y') }} — wersja {{ config('app.version') }}</p>
    </footer>
</body>
</html>
