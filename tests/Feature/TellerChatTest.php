<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TellerChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_mengirim_format_json_dan_menyimpan_pesan(): void
    {
        $reply = '{"jawaban":"Rp50.000.000","sumber_ditemukan":true,"tingkat_keyakinan":"tinggi"}';
        Http::fake(['*/api/chat' => Http::response(['message' => ['content' => $reply]])]);

        $this->actingAs(User::factory()->create())
            ->postJson('/chat/sessions', ['message' => 'Berapa limit transfer harian nasabah?'])
            ->assertStatus(201);

        Http::assertSent(fn ($request) => $request['format'] === 'json'
            && $request['options']['temperature'] == 0
            && $request['messages'][0]['role'] === 'system');

        $this->assertDatabaseCount('chat_messages', 2);
    }

    public function test_jawaban_di_luar_skema_ditolak(): void
    {
        Http::fake(['*/api/chat' => Http::response(['message' => ['content' => '{"salah":1}']])]);

        $this->actingAs(User::factory()->create())
            ->postJson('/chat/sessions', ['message' => 'Halo'])
            ->assertStatus(502);

        $this->assertDatabaseCount('chat_sessions', 0);
    }
}
