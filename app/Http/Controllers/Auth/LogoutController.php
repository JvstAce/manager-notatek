<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\AuditEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** API-05 – wylogowanie (RF-02). */
class LogoutController extends Controller
{
    public function __invoke(Request $request, AuditLogger $audit)
    {
        $audit->log(AuditEvent::LOGOUT, $request->user());

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Wylogowano.');
    }
}
