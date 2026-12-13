<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\NoteController;
use Illuminate\Support\Facades\Route;

/*
| Trasy aplikacji – identyfikatory API-xx zgodne z Częścią 2 (rozdz. 6) i api/openapi.yaml.
| Wersja 1.1 nie zawiera jeszcze API-13 (eksport CSV), API-16/17 (udostępnianie)
| ani API-18/19 (ustawienia przypomnień) – zaplanowane na wersję 2.0.
*/

Route::get('/', function () {
    $user = auth()->user();

    return redirect()->route($user?->isAdmin() ? 'admin.users.index' : 'notes.index');
});

// Gość
Route::middleware('guest')->group(function () {
    Route::get('register', [RegisterController::class, 'create'])->name('register');                        // API-01
    Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:register');           // API-02
    Route::get('login', [LoginController::class, 'create'])->name('login');                                  // API-03
    Route::post('login', [LoginController::class, 'store']);                                                 // API-04
});

// Zalogowany użytkownik (dowolna rola)
Route::middleware(['auth', 'account.active'])->group(function () {
    Route::post('logout', LogoutController::class)->name('logout');                                          // API-05

    // Student
    Route::middleware('role:student')->group(function () {
        Route::resource('notes', NoteController::class);                                                     // API-06 – API-12
        Route::get('attachments/{attachment}/download', [AttachmentController::class, 'download'])
            ->name('attachments.download');                                                                  // API-14
        Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy'])
            ->name('attachments.destroy');                                                                   // API-15
    });

    // Administrator
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');                         // API-20
        Route::post('users/{user}/block', [UserController::class, 'block'])->name('users.block');           // API-21
        Route::post('users/{user}/unblock', [UserController::class, 'unblock'])->name('users.unblock');     // API-22
    });
});
