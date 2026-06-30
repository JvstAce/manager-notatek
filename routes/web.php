<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\NoteController;
use Illuminate\Support\Facades\Route;


Route::get('/', function () {
    return redirect()->route('notes.index');
});


Route::resource('notes', NoteController::class);


Route::get('attachments/{attachment}/download', [AttachmentController::class, 'download'])
    ->name('attachments.download');
Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy'])
    ->name('attachments.destroy');
