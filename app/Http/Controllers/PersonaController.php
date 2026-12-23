<?php

namespace App\Http\Controllers;

use App\Models\AiPersona;
use App\Services\OllamaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PersonaController extends Controller
{
    public function index()
    {
        $personas = AiPersona::where('user_id', Auth::id())->orderBy('name')->get();

        return view('personas.index', compact('personas'));
    }

    public function create(OllamaService $ollama)
    {
        return view('personas.create', ['models' => $ollama->listModels()]);
    }

    public function store(Request $request)
    {
        $persona = $this->save($request, new AiPersona(['user_id' => Auth::id()]));

        return $request->expectsJson()
            ? response()->json($persona, 201)
            : redirect()->route('personas.index')->with('success', 'Persona ditambahkan.');
    }

    public function edit(AiPersona $persona, OllamaService $ollama)
    {
        abort_unless($persona->user_id === Auth::id(), 403);

        return view('personas.edit', ['persona' => $persona, 'models' => $ollama->listModels()]);
    }

    public function update(Request $request, AiPersona $persona)
    {
        abort_unless($persona->user_id === Auth::id(), 403);

        $this->save($request, $persona);

        return $request->expectsJson()
            ? response()->json($persona)
            : redirect()->route('personas.index')->with('success', 'Persona diperbarui.');
    }

    public function destroy(Request $request, AiPersona $persona)
    {
        abort_unless($persona->user_id === Auth::id(), 403);

        $persona->delete();

        return $request->expectsJson()
            ? response()->json(null, 204)
            : redirect()->route('personas.index')->with('success', 'Persona dihapus.');
    }

    private function save(Request $request, AiPersona $persona): AiPersona
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'system_prompt' => ['required', 'string', 'max:5000'],
            'default_model' => ['nullable', 'string', 'max:100'],
            'temperature' => ['required', 'numeric', 'between:0,2'],
            'top_p' => ['required', 'numeric', 'between:0,1'],
            'num_ctx' => ['required', 'integer', 'min:512', 'max:32768'],
            'max_tokens' => ['nullable', 'integer', 'min:1'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $data['is_default'] = $request->boolean('is_default');

        DB::transaction(function () use ($persona, $data) {
            $persona->fill($data)->save();

            if ($persona->is_default) {
                AiPersona::where('user_id', Auth::id())
                    ->where('id', '!=', $persona->id)
                    ->update(['is_default' => false]);
            }
        });

        return $persona;
    }
}
