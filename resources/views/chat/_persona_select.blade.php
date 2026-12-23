<select name="ai_persona_id" class="form-select mb-2">
    <option value="">Persona default</option>
    @foreach ($personas as $persona)
        <option value="{{ $persona->id }}">{{ $persona->name }}</option>
    @endforeach
</select>
