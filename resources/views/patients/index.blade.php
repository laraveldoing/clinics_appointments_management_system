@extends('layouts.app')

@section('title', 'Pacientes')

@section('content')
    <main class="card">
        <h1>Pacientes</h1>

        @if (session('status'))
            <p role="status" style="color:#166534;">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div data-error-summary tabindex="-1" role="alert" style="color:#991b1b;">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="GET" action="{{ route('patients.index') }}" aria-label="Buscar pacientes" style="display:flex;gap:.75rem;align-items:end;margin-bottom:1rem;">
            <div>
                <label for="search">Buscar por nombre, teléfono o correo</label>
                <input id="search" name="search" type="search" value="{{ $search }}" autocomplete="off" enterkeyhint="search" style="display:block;min-width:18rem;padding:.625rem;">
            </div>
            @if ($archived)
                <input type="hidden" name="archived" value="1">
            @endif
            <button type="submit" style="padding:.625rem 1rem;">Buscar</button>
            @if (! $archived)
                <a href="{{ route('patients.index', ['archived' => 1]) }}" style="padding:.625rem 1rem;">Archivados</a>
            @else
                <a href="{{ route('patients.index') }}" style="padding:.625rem 1rem;">Activos</a>
            @endif
            @if (! $archived)
                <a href="{{ route('patients.create') }}" style="margin-inline-start:auto;padding:.625rem 1rem;">Nuevo paciente</a>
            @endif
        </form>

        <div tabindex="0" role="region" aria-label="Lista de pacientes" style="overflow:auto;max-inline-size:100%;">
            <table style="width:100%;border-collapse:collapse;">
                <caption style="text-align:start;font-weight:600;margin-bottom:.5rem;">
                    {{ $archived ? 'Pacientes archivados' : 'Pacientes activos' }}
                </caption>
                <thead>
                    <tr>
                        <th scope="col" style="text-align:start;padding:.75rem;border-bottom:1px solid #cbd5e1;">Nombre</th>
                        <th scope="col" style="text-align:start;padding:.75rem;border-bottom:1px solid #cbd5e1;">Teléfono</th>
                        <th scope="col" style="text-align:start;padding:.75rem;border-bottom:1px solid #cbd5e1;">Correo</th>
                        <th scope="col" style="text-align:start;padding:.75rem;border-bottom:1px solid #cbd5e1;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($patients as $patient)
                        <tr>
                            <th scope="row" style="text-align:start;padding:.75rem;border-bottom:1px solid #e2e8f0;">{{ $patient->full_name }}</th>
                            <td style="padding:.75rem;border-bottom:1px solid #e2e8f0;">{{ $patient->phone }}</td>
                            <td style="padding:.75rem;border-bottom:1px solid #e2e8f0;">{{ $patient->email ?? '—' }}</td>
                            <td style="padding:.75rem;border-bottom:1px solid #e2e8f0;">
                                @if (! $archived)
                                    <a href="{{ route('patients.edit', $patient) }}">Editar</a>
                                    <form method="POST" action="{{ route('patients.archive', $patient->id) }}" style="display:inline;">
                                        @csrf
                                        <button type="submit" style="margin-inline-start:.5rem;">Archivar</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('patients.restore', $patient->id) }}" style="display:inline;">
                                        @csrf
                                        <button type="submit">Restaurar</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="padding:1.5rem;text-align:center;">No hay pacientes que mostrar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $patients->links() }}
    </main>
@endsection
