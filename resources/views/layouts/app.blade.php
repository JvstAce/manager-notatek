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
            <a href="{{ route('notes.index') }}" class="navbar-brand">📒 Manager Notatek Studenta</a>
            <div class="navbar-links">
                <a href="{{ route('notes.index') }}">Wszystkie notatki</a>
                <a href="{{ route('notes.create') }}" class="btn btn-primary btn-sm">+ Dodaj notatkę</a>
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
        <p>Manager Notatek Studenta &copy; {{ date('Y') }} — projekt studencki Laravel</p>
    </footer>
</body>
</html>
