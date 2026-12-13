<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\AuditEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * API-03, API-04 – logowanie (RF-02). Po 5 nieudanych próbach dla adresu e-mail
 * logowanie jest blokowane na 15 minut (licznik w cache – Z-04).
 */
class LoginController extends Controller
{
    public const MAX_ATTEMPTS = 5;
    public const DECAY_SECONDS = 900;

    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request, AuditLogger $audit)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Adres e-mail jest wymagany.',
            'email.email' => 'Podaj poprawny adres e-mail.',
            'password.required' => 'Hasło jest wymagane.',
        ]);

        $email = mb_strtolower(trim($credentials['email']));
        $key = 'login:'.$email;

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
            throw ValidationException::withMessages([
                'email' => "Zbyt wiele prób. Spróbuj ponownie za {$minutes} min.",
            ]);
        }

        if (! Auth::attempt(['email' => $email, 'password' => $credentials['password']])) {
            RateLimiter::hit($key, self::DECAY_SECONDS);
            $known = User::where('email', $email)->first();
            $audit->log(AuditEvent::LOGIN_FAILED, $known, null, $known ? [] : ['email' => $email]);

            if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
                $audit->log(AuditEvent::LOCKOUT, $known, null, ['email' => $email]);
            }

            // Komunikat nie zdradza, czy konto istnieje (Część 2, rozdz. 9.1).
            throw ValidationException::withMessages(['email' => 'Nieprawidłowy e-mail lub hasło.']);
        }

        $user = $request->user();

        if ($user->isBlocked()) {
            Auth::guard('web')->logout();
            $audit->log(AuditEvent::LOGIN_FAILED, $user, null, ['reason' => 'blocked']);
            throw ValidationException::withMessages(['email' => 'Konto zostało zablokowane.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $audit->log(AuditEvent::LOGIN_SUCCESS, $user);

        return redirect()->intended($user->isAdmin() ? route('admin.users.index') : route('notes.index'));
    }
}
