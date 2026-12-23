<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonaTest extends TestCase
{
    use RefreshDatabase;

    public function test_parameter_di_luar_batas_ditolak(): void
    {
        $response = $this->actingAs(User::factory()->create())->postJson('/personas', [
            'name' => 'Uji',
            'system_prompt' => 'Uji validasi',
            'temperature' => 2.5,
            'top_p' => 1.2,
            'num_ctx' => 4096,
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['temperature', 'top_p']);

        file_put_contents(base_path('bukti_422.json'), $response->getContent());
    }
}
