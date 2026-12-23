<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\PersonaController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/sessions', [ChatController::class, 'store'])->name('chat.sessions.store');
    Route::delete('/chat/sessions/{chatSession}', [ChatController::class, 'destroy'])->name('chat.sessions.destroy');
    Route::post('/chat/sessions/{chatSession}/messages', [ChatController::class, 'storeMessage'])->name('chat.messages.store');
    Route::patch('/chat/sessions/{chatSession}', [ChatController::class, 'updateSession'])->name('chat.sessions.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('personas', PersonaController::class)->except(['show']);
});


require __DIR__.'/auth.php';
