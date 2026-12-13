<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\AuditEvent;
use Illuminate\Support\Facades\Auth;

/** API-01, API-02 – rejestracja konta studenta (RF-01). */
class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, AuditLogger $audit)
    {
        $user = User::create($request->validated()); // rola domyślna: student

        $audit->log(AuditEvent::REGISTER, $user, $user);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('notes.index')->with('success', 'Konto zostało utworzone. Witaj, '.$user->name.'!');
    }
}
