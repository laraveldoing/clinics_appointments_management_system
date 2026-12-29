@extends('layouts.app')

@section('title', 'Editar paciente')

@section('content')
    <main class="card">
        <h1>Editar paciente</h1>
        @include('patients.form', ['patient' => $patient, 'action' => route('patients.update', $patient), 'method' => 'PUT', 'submitLabel' => 'Guardar cambios'])
    </main>
@endsection
