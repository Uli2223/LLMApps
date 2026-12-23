<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('teller:uji {pertanyaan}', function (string $pertanyaan) {
    \Illuminate\Support\Facades\Auth::setUser(\App\Models\User::firstOrFail());
    $request = \Illuminate\Http\Request::create('/chat/sessions', 'POST', ['message' => $pertanyaan]);
    $response = app()->call([app(\App\Http\Controllers\ChatController::class), 'store'], ['request' => $request]);
    $data = json_decode($response->getContent(), true);
    $this->line($data['raw'] ?? $data['message']);
});
