@php
    $persona ??= new \App\Models\AiPersona(['temperature' => 0.7, 'top_p' => 0.9, 'num_ctx' => 4096]);
    $selected = old('default_model', $persona->default_model);
@endphp

@if ($errors->any())
    <div class="alert alert-danger">
        @foreach ($errors->all() as $error) <div>{{ $error }}</div> @endforeach
    </div>
@endif

<label class="form-label">Nama</label>
<input name="name" class="form-control mb-3" value="{{ old('name', $persona->name) }}" required>

<label class="form-label">Deskripsi</label>
<input name="description" class="form-control mb-3" value="{{ old('description', $persona->description) }}">

<label class="form-label">System Prompt</label>
<textarea name="system_prompt" rows="8" class="form-control mb-3" required>{{ old('system_prompt', $persona->system_prompt) }}</textarea>

<label class="form-label">Model</label>
<select name="default_model" class="form-select mb-3">
    <option value="">Default aplikasi</option>
    @foreach (collect($models)->push($selected)->filter()->unique() as $model)
        <option value="{{ $model }}" @selected($selected === $model)>{{ $model }}</option>
    @endforeach
</select>

@foreach (['temperature' => '0.1', 'top_p' => '0.05', 'num_ctx' => '1', 'max_tokens' => '1'] as $field => $step)
    <label class="form-label">{{ $field }}</label>
    <input type="number" step="{{ $step }}" name="{{ $field }}" class="form-control mb-3" value="{{ old($field, $persona->$field) }}">
@endforeach

<div class="form-check mb-3">
    <input type="checkbox" name="is_default" value="1" id="is_default" class="form-check-input" @checked(old('is_default', $persona->is_default))>
    <label for="is_default" class="form-check-label">Jadikan default</label>
</div>

<button class="btn btn-primary">Simpan</button>
<a href="{{ route('personas.index') }}" class="btn btn-secondary">Batal</a>
