@extends('adminlte::page')

@section('title', 'AI Chat')

@section('content_header')
    <h1 class="m-0">AI Chat</h1>
@stop

@section('content')
<div class="row">

    {{-- SIDEBAR RIWAYAT CHAT --}}
    <div class="col-md-4 col-lg-3">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Riwayat Chat</h3>
            </div>

            <div class="card-body">
                <form action="{{ route('chat.sessions.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="model"
                        value="{{ config('services.ollama.default_model') }}">

                    <button type="submit" class="btn btn-primary btn-block w-100 mb-3">
                        <i class="bi bi-plus-circle"></i> Chat Baru
                    </button>
                </form>

                <div class="mb-3">
                    <strong>Status Ollama:</strong>
                    @if ($isOnline)
                        <span class="badge bg-success">Online</span>
                    @else
                        <span class="badge bg-danger">Offline</span>
                    @endif
                </div>

                <hr>

                @forelse ($sessions as $item)
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <a href="{{ route('chat.index', ['session' => $item->id]) }}"
                           class="text-decoration-none text-truncate
                           {{ $activeSession && $activeSession->id === $item->id ? 'fw-bold' : '' }}">
                            <i class="bi bi-chat-left-text"></i>
                            {{ $item->title }}
                        </a>

                        <form action="{{ route('chat.sessions.destroy', $item) }}"
                              method="POST"
                              onsubmit="return confirm('Hapus sesi chat ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="text-muted text-center">Belum ada riwayat chat.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- AREA CHAT --}}
    <div class="col-md-8 col-lg-9">
        <div class="card">

            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">
                    {{ $activeSession ? $activeSession->title : 'Percakapan Baru' }}
                </h3>

                @if ($activeSession)
                    <select id="modelSelect" class="form-control form-control-sm"
                            style="width: auto;">
                        @foreach ($models as $model)
                            <option value="{{ $model }}"
                                {{ $activeSession->model === $model ? 'selected' : '' }}>
                                {{ $model }}
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div class="card-body">
                @if ($activeSession)

                    <div id="chatMessages"
                         class="border rounded p-3 mb-3"
                         style="height: 450px; overflow-y: auto;">

                        @forelse ($messages as $message)
                            <div class="d-flex mb-3 {{ $message->role === 'user' ? 'justify-content-end' : 'justify-content-start' }}">
                                <div class="p-3 rounded {{ $message->role === 'user' ? 'bg-primary text-white' : 'bg-light text-dark' }}" style="max-width: 80%; min-width: 180px;">
                                    <strong class="d-block mb-1 text-start">{{ $message->role === 'user' ? 'Kamu' : 'AI Assistant' }}</strong>
                                    <div class="text-start" style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ $message->content }}</div>
                                </div>
                            </div>
                        @empty
                            <p class="text-muted text-center mt-5" id="emptyMessage">
                                Mulai percakapan dengan AI Assistant.
                            </p>
                        @endforelse

                    </div>

                    <div id="loadingMessage" class="text-muted mb-2" style="display: none;">
                        <i class="bi bi-three-dots"></i> AI sedang mengetik...
                    </div>

                    <form id="chatForm">
                        <div class="input-group">
                            <textarea id="messageInput"
                                      class="form-control"
                                      rows="2"
                                      placeholder="Tulis pesan kamu..."
                                      required></textarea>

                            <button type="submit" id="sendButton" class="btn btn-primary">
                                <i class="bi bi-send"></i> Kirim
                            </button>
                        </div>
                    </form>

                @else

                    <div class="text-center py-5">
                        <i class="bi bi-robot" style="font-size: 60px;"></i>
                        <h4 class="mt-3">Selamat datang di AI Chat!</h4>
                        <p class="text-muted">
                            Mulai percakapan baru dengan AI Assistant.
                        </p>

                        <form action="{{ route('chat.sessions.store') }}" method="POST">
                            @csrf
                            <input type="hidden" name="model"
                                value="{{ config('services.ollama.default_model') }}">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-plus-circle"></i> Mulai Chat
                            </button>
                        </form>
                    </div>

                @endif
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
@if ($activeSession)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const chatForm = document.getElementById('chatForm');
    const messageInput = document.getElementById('messageInput');
    const sendButton = document.getElementById('sendButton');
    const chatMessages = document.getElementById('chatMessages');
    const loadingMessage = document.getElementById('loadingMessage');
    const modelSelect = document.getElementById('modelSelect');

    const csrfToken = '{{ csrf_token() }}';
    const chatUrl = @json(route('chat.messages.store', $activeSession));

    function addMessage(role, content) {
        const wrapper = document.createElement('div');
        wrapper.className = 'd-flex mb-3 ' +
            (role === 'user' ? 'justify-content-end' : 'justify-content-start');

        const bubble = document.createElement('div');
        bubble.className = 'p-3 rounded ' +
            (role === 'user' ? 'bg-primary text-white' : 'bg-light text-dark');

        bubble.style.maxWidth = '80%';
        bubble.style.minWidth = '180px';

        const name = document.createElement('strong');
        name.className = 'd-block mb-1 text-start';
        name.textContent = role === 'user' ? 'Kamu' : 'AI Assistant';

        const text = document.createElement('div');
        text.className = 'text-start';
        text.style.whiteSpace = 'pre-wrap';
        text.style.overflowWrap = 'anywhere';
        text.textContent = content;

        bubble.appendChild(name);
        bubble.appendChild(text);
        wrapper.appendChild(bubble);
        chatMessages.appendChild(wrapper);

        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    chatForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        const message = messageInput.value.trim();

        if (!message) return;

        sendButton.disabled = true;
        messageInput.disabled = true;
        loadingMessage.style.display = 'block';

        try {
            const response = await fetch(chatUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    message: message,
                    model: modelSelect.value
                })
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Terjadi kesalahan saat mengirim pesan.');
            }

            const emptyMessage = document.getElementById('emptyMessage');
            if (emptyMessage) emptyMessage.remove();

            addMessage('user', data.user_message.content);
            addMessage('assistant', data.assistant_message.content);

            messageInput.value = '';
            messageInput.focus();

            const title = document.querySelector('.card-title');
            if (title && data.session_title) {
                title.textContent = data.session_title;
            }

        } catch (error) {
            alert(error.message);
        } finally {
            sendButton.disabled = false;
            messageInput.disabled = false;
            loadingMessage.style.display = 'none';
        }
    });

    chatMessages.scrollTop = chatMessages.scrollHeight;
});
</script>
@endif
@stop
