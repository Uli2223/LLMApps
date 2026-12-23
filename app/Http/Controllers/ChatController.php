<?php

namespace App\Http\Controllers;

use App\Models\ChatSession;
use App\Services\OllamaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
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

        return view('chat.index', compact('sessions', 'activeSession', 'messages', 'models', 'isOnline'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['model' => ['nullable', 'string', 'max:100']]);

        $session = ChatSession::create([
            'user_id' => Auth::id(),
            'title' => 'New Chat',
            'model' => $data['model'] ?? config('services.ollama.default_model'),
        ]);

        return redirect()->route('chat.index', ['session' => $session->id]);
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

        try {
            $reply = $ollama->chat($model, $history);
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