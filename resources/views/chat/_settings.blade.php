<details class="mb-3">
    <summary>Pengaturan (Persona: {{ $activeSession->persona?->name ?? 'tidak ada' }})</summary>
    <form action="{{ route('chat.sessions.update', $activeSession) }}" method="POST" class="mt-2">
        @csrf
        @method('PATCH')
        <label class="form-label">System Prompt</label>
        <textarea name="system_prompt" rows="4" class="form-control mb-2">{{ $activeSession->system_prompt }}</textarea>
        @foreach (['temperature' => '0.1', 'top_p' => '0.05', 'num_ctx' => '1', 'max_tokens' => '1'] as $field => $step)
            <label class="form-label">{{ $field }}</label>
            <input type="number" step="{{ $step }}" name="{{ $field }}" class="form-control mb-2" value="{{ $activeSession->$field }}">
        @endforeach
        <button class="btn btn-sm btn-primary">Simpan</button>
    </form>
</details>
