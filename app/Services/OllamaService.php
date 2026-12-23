<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class OllamaService
{
    private function url(string $path): string
    {
        return rtrim(config('services.ollama.base_url'), '/').$path;
    }

    public function listModels(): array
    {
        try {
            $response = Http::timeout(5)->get($this->url('/api/tags'));

            if (! $response->successful()) {
                return [];
            }

            return collect($response->json('models', []))
                ->pluck('name')
                ->filter(fn ($name) => $name && ! str_contains(strtolower($name), 'embed'))
                ->values()
                ->all();
        } catch (Throwable $e) {
            return [];
        }
    }

    public function chat(string $model, array $messages): string
    {
        try {
            $response = Http::timeout(config('services.ollama.timeout', 120))
                ->post($this->url('/api/chat'), [
                    'model' => $model,
                    'messages' => $messages,
                    'stream' => false,
                ]);
        } catch (Throwable $e) {
            throw new RuntimeException('Tidak bisa terhubung ke Ollama. Pastikan Ollama sedang berjalan.', 0, $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Ollama mengembalikan error: '.($response->json('error') ?? 'HTTP '.$response->status()));
        }

        $content = $response->json('message.content');

        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('Respons Ollama tidak valid.');
        }

        return $content;
    }
}