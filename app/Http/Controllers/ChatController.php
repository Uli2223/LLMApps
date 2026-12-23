<?php

namespace App\Http\Controllers;

use App\Models\AiPersona;
use App\Models\ChatSession;
use App\Services\OllamaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;

class ChatController extends Controller
{
    public function index(Request $request, OllamaService $ollama)
    {
        $sessions = ChatSession::where('user_id', Auth::id())->latest('updated_at')->latest('id')->get();

        $activeSession = $request->filled('session')
            ? $sessions->firstWhere('id', (int) $request->query('session'))
            : $sessions->first();

        abort_if($request->filled('session') && ! $activeSession, 404);

        $models = $ollama->listModels();
        $isOnline = count($models) > 0;

        if (! $isOnline) {
            $models = [config('services.ollama.default_model')];
        }

        $messages = $activeSession ? $activeSession->messages()->orderBy('id')->get() : collect();
        $personas = AiPersona::where('user_id', Auth::id())->orderBy('name')->get();

        return view('chat.index', compact('sessions', 'activeSession', 'messages', 'models', 'isOnline', 'personas'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'message' => ['nullable', 'string', 'max:10000'],
            'model' => ['nullable', 'string', 'max:100'],
            'ai_persona_id' => ['nullable', 'integer', Rule::exists('ai_personas', 'id')->where('user_id', Auth::id())],
        ]);

        if (! empty($data['message'])) {
            return $this->answerFromDocument($data);
        }

        $query = AiPersona::where('user_id', Auth::id());

        $persona = empty($data['ai_persona_id'])
            ? $query->where('is_default', true)->first()
            : $query->find($data['ai_persona_id']);

        $session = ChatSession::create([
            'user_id' => Auth::id(),
            'title' => 'New Chat',
            'model' => $data['model'] ?? $persona?->default_model ?? config('services.ollama.default_model'),
            'ai_persona_id' => $persona?->id,
            'system_prompt' => $persona?->system_prompt,
            'temperature' => $persona?->temperature,
            'top_p' => $persona?->top_p,
            'num_ctx' => $persona?->num_ctx,
            'max_tokens' => $persona?->max_tokens,
        ]);

        return redirect()->route('chat.index', ['session' => $session->id]);
    }

    private function answerFromDocument(array $data)
    {
        set_time_limit((int) config('services.ollama.timeout', 120) + 30);

        $session = ChatSession::create([
            'user_id' => Auth::id(),
            'title' => Str::limit($data['message'], 40),
            'model' => config('assistant.model'),
            'ai_persona_id' => $data['ai_persona_id'] ?? null,
            'system_prompt' => file_get_contents(config('assistant.prompt_path'))
                ."\n\nDOKUMEN\n".file_get_contents(config('assistant.document_path')),
            'temperature' => config('assistant.temperature'),
            'num_ctx' => config('assistant.num_ctx'),
        ]);

        $session->messages()->create(['role' => 'user', 'content' => $data['message']]);

        $history = $session->messages()->orderBy('id')->get()
            ->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])
            ->all();

        array_unshift($history, ['role' => 'system', 'content' => $session->system_prompt]);

        try {
            $reply = app(OllamaService::class)->chat(
                $session->model,
                $history,
                $session->only(['temperature', 'num_ctx']),
                'json'
            );

            $json = json_decode($reply, true);

            if (! is_string($json['jawaban'] ?? null)
                || ! is_bool($json['sumber_ditemukan'] ?? null)
                || ! in_array($json['tingkat_keyakinan'] ?? null, ['tinggi', 'sedang', 'rendah'], true)) {
                throw new RuntimeException('Format JSON dari model tidak sesuai skema: '.$reply);
            }
        } catch (RuntimeException $e) {
            $session->delete();

            return response()->json(['message' => $e->getMessage()], 502);
        }

        $session->messages()->create(['role' => 'assistant', 'content' => $reply]);

        return response()->json(['session_id' => $session->id, 'raw' => $reply], 201);
    }

    public function updateSession(Request $request, ChatSession $chatSession)
    {
        abort_unless($chatSession->user_id === Auth::id(), 403);

        $data = $request->validate([
            'model' => ['sometimes', 'required', 'string', 'max:100'],
            'system_prompt' => ['nullable', 'string', 'max:5000'],
            'temperature' => ['nullable', 'numeric', 'between:0,2'],
            'top_p' => ['nullable', 'numeric', 'between:0,1'],
            'num_ctx' => ['nullable', 'integer', 'min:512', 'max:32768'],
            'max_tokens' => ['nullable', 'integer', 'min:1'],
        ]);

        $chatSession->update($data);

        return $request->expectsJson()
            ? response()->json($chatSession)
            : redirect()->route('chat.index', ['session' => $chatSession->id]);
    }

    public function destroy(ChatSession $chatSession)
    {
        abort_unless($chatSession->user_id === Auth::id(), 403);

        $chatSession->delete();

        return redirect()->route('chat.index');
    }

    public function storeMessage(Request $request, ChatSession $chatSession, OllamaService $ollama)
    {
        abort_unless($chatSession->user_id === Auth::id(), 403);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:10000'],
            'model' => ['nullable', 'string', 'max:100'],
        ]);

        // Model lokal bisa lambat, jadi batas waktu PHP harus lebih panjang.
        set_time_limit((int) config('services.ollama.timeout', 120) + 30);

        $model = $data['model'] ?? $chatSession->model;

        $userMessage = $chatSession->messages()->create(['role' => 'user', 'content' => $data['message']]);

        $history = $chatSession->messages()->orderBy('id')->get()
            ->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])
            ->all();

        if (filled($chatSession->system_prompt)) {
            array_unshift($history, ['role' => 'system', 'content' => $chatSession->system_prompt]);
        }

        try {
            $reply = $ollama->chat($model, $history, $chatSession->only(['temperature', 'top_p', 'num_ctx', 'max_tokens']));
        } catch (RuntimeException $e) {
            $userMessage->delete();

            return response()->json(['message' => $e->getMessage()], 502);
        }

        $assistantMessage = $chatSession->messages()->create(['role' => 'assistant', 'content' => $reply]);

        $chatSession->model = $model;
        if ($chatSession->title === 'New Chat') {
            $chatSession->title = Str::limit($data['message'], 40);
        }
        $chatSession->save();
        $chatSession->touch();

        return response()->json([
            'user_message' => $userMessage,
            'assistant_message' => $assistantMessage,
            'session_title' => $chatSession->title,
        ]);
    }
}
