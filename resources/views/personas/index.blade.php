@extends('adminlte::page')

@section('title', 'Persona')

@section('content_header')
    <h1 class="m-0">Persona / Agent</h1>
@stop

@section('content')
@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<a href="{{ route('personas.create') }}" class="btn btn-primary mb-3">+ Tambah Persona</a>

<div class="card">
    <div class="card-body table-responsive">
        <table class="table">
            <thead>
                <tr><th>Nama</th><th>Model</th><th>Temperature</th><th>Top P</th><th>Num Ctx</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($personas as $item)
                    <tr>
                        <td>
                            {{ $item->name }}
                            @if ($item->is_default) <span class="badge bg-success">Default</span> @endif
                        </td>
                        <td>{{ $item->default_model ?? 'Default aplikasi' }}</td>
                        <td>{{ $item->temperature }}</td>
                        <td>{{ $item->top_p }}</td>
                        <td>{{ $item->num_ctx }}</td>
                        <td class="d-flex gap-2">
                            <a href="{{ route('personas.edit', $item) }}" class="btn btn-sm btn-warning">Edit</a>
                            <form action="{{ route('personas.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus persona ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">Belum ada persona.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
