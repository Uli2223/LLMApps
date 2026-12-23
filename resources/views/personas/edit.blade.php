@extends('adminlte::page')

@section('title', 'Edit Persona')

@section('content_header')
    <h1 class="m-0">Edit Persona</h1>
@stop

@section('content')
<form action="{{ route('personas.update', $persona) }}" method="POST" class="card card-body">
    @csrf
    @method('PUT')
    @include('personas._form')
</form>
@stop
