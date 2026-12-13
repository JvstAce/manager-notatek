{{-- Strona błędu 404 – bez szczegółów technicznych (Część 2, rozdz. 9.4) --}}
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nie znaleziono – Manager Notatek Studenta</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
    <main class="container">
        <div class="card error-page">
            <p class="error-code">404</p>
            <h1>Nie znaleziono</h1>
            <p>Nie znaleziono.</p>
            <a href="{{ url('/') }}" class="btn btn-primary">Przejdź do strony głównej</a>
        </div>
    </main>
</body>
</html>
