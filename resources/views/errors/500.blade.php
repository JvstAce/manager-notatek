{{-- Strona błędu 500 – bez szczegółów technicznych (Część 2, rozdz. 9.4) --}}
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Błąd serwera – Manager Notatek Studenta</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
    <main class="container">
        <div class="card error-page">
            <p class="error-code">500</p>
            <h1>Błąd serwera</h1>
            <p>Wystąpił błąd. Spróbuj ponownie później.</p>
            <a href="{{ url('/') }}" class="btn btn-primary">Przejdź do strony głównej</a>
        </div>
    </main>
</body>
</html>
