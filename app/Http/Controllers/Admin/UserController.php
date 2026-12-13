<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountBlockService;
use Illuminate\Http\Request;

/**
 * API-20 – API-22: panel kont administratora (RF-16).
 * Panel celowo nie wyświetla notatek ani załączników użytkowników.
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->with('activeBlock')
            ->withCount('notes')
            ->when($request->filled('email'), fn ($q) => $q->whereRaw(
                'LOWER(email) LIKE ?', ['%'.mb_strtolower($request->input('email')).'%']
            ))
            ->orderBy('role')
            ->orderBy('email')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function block(Request $request, User $user, AccountBlockService $blocks)
    {
        $data = $request->validate(
            ['reason' => ['required', 'string', 'max:500']],
            ['reason.required' => 'Podaj powód blokady.', 'reason.max' => 'Powód może mieć maksymalnie 500 znaków.']
        );

        $blocks->block($user, $request->user(), trim($data['reason']));

        return redirect()->route('admin.users.index')->with('success', "Konto {$user->email} zostało zablokowane.");
    }

    public function unblock(Request $request, User $user, AccountBlockService $blocks)
    {
        $blocks->unblock($user, $request->user());

        return redirect()->route('admin.users.index')->with('success', "Konto {$user->email} zostało odblokowane.");
    }
}
