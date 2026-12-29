@extends('layouts.app')

@section('title', 'Nuevo paciente')

@section('content')
    <main class="card">
        <h1>Nuevo paciente</h1>
        @include('patients.form', ['patient' => null, 'action' => route('patients.store'), 'method' => 'POST', 'submitLabel' => 'Guardar paciente'])
    </main>
@endsection
