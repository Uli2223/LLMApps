@extends('adminlte::page')

@section('title', 'Tambah Persona')

@section('content_header')
    <h1 class="m-0">Tambah Persona</h1>
@stop

@section('content')
<form action="{{ route('personas.store') }}" method="POST" class="card card-body">
    @csrf
    @include('personas._form')
</form>
@stop
