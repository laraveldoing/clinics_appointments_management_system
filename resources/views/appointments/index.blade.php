@extends('layouts.app')

@section('title', 'Citas')

@section('content')
    <div class="card">
        @if (session('status'))
            <div role="status" style="background:#f0fdf4;color:#166534;border-radius:.375rem;padding:.75rem;margin-bottom:1rem;">
                {{ session('status') }}
            </div>
        @endif

        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
            <h1 style="font-size:1.25rem;font-weight:600;margin:0;">Citas</h1>
            @can('create', \App\Models\Appointment::class)
                <a href="{{ route('appointments.create') }}" style="background:#0f172a;color:#fff;border-radius:.375rem;padding:.5rem .75rem;font-size:.875rem;font-weight:600;text-decoration:none;">
                    Nueva cita
                </a>
            @endcan
        </div>

        @if ($appointments->total() === 0)
            <p style="color:#475569;">{{ $emptyMessage }}</p>
        @elseif ($appointments->isEmpty())
            <p style="color:#475569;">Esta página no tiene resultados. Vuelve a la primera página.</p>
        @else
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:.875rem;">
                    <thead>
                        <tr style="text-align:left;border-bottom:1px solid #e2e8f0;">
                            <th scope="col" style="padding:.5rem;">Fecha</th>
                            <th scope="col" style="padding:.5rem;">Paciente</th>
                            <th scope="col" style="padding:.5rem;">Doctor</th>
                            <th scope="col" style="padding:.5rem;">Estado</th>
                            <th scope="col" style="padding:.5rem;">Motivo</th>
                            <th scope="col" style="padding:.5rem;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($appointments as $appointment)
                            <tr style="border-bottom:1px solid #f1f5f9;">
                                <td style="padding:.5rem;white-space:nowrap;">{{ $appointment->start_time->format('d/m/Y H:i') }}</td>
                                <td style="padding:.5rem;">{{ $appointment->patient?->full_name ?? '—' }}</td>
                                <td style="padding:.5rem;">{{ $appointment->doctor?->name ?? '—' }}</td>
                                <td style="padding:.5rem;">
                                    {{ $appointment->statusLabel() }}
                                    @if ($appointment->cancellation_note)
                                        <p style="color:#475569;margin:.25rem 0 0;">Nota: {{ $appointment->cancellation_note }}</p>
                                    @endif
                                </td>
                                <td style="padding:.5rem;">{{ $appointment->reason ?? '—' }}</td>
                                <td style="padding:.5rem;white-space:nowrap;">
                                    @can('reschedule', $appointment)
                                        <a href="{{ route('appointments.reschedule.edit', $appointment) }}" style="color:#1d4ed8;">Reprogramar</a>
                                    @endcan
                                    @can('cancel', $appointment)
                                        <a href="{{ route('appointments.cancel.confirm', $appointment) }}" style="color:#b91c1c;margin-left:.5rem;">Cancelar</a>
                                    @endcan
                                    @can('complete', $appointment)
                                        <form action="{{ route('appointments.complete.store', $appointment) }}" method="POST" style="display:inline;margin-left:.5rem;">
                                            @csrf
                                            @method('PUT')
                                            <input
                                                type="text"
                                                name="cancellation_note"
                                                maxlength="500"
                                                aria-label="Nota de completación (opcional)"
                                                placeholder="Nota opcional"
                                                style="width:9rem;border:1px solid #cbd5e1;border-radius:.375rem;padding:.25rem;font-size:.75rem;"
                                            >
                                            <button type="submit" style="background:#15803d;color:#fff;border:0;border-radius:.375rem;padding:.25rem .5rem;font-size:.75rem;cursor:pointer;" title="Completar cita">
                                                Completar
                                            </button>
                                        </form>
                                    @endcan
                                    @can('markNoShow', $appointment)
                                        <form action="{{ route('appointments.no-show.store', $appointment) }}" method="POST" style="display:inline;margin-left:.5rem;">
                                            @csrf
                                            @method('PUT')
                                            <input
                                                type="text"
                                                name="cancellation_note"
                                                maxlength="500"
                                                aria-label="Nota de no asistencia (opcional)"
                                                placeholder="Nota opcional"
                                                style="width:9rem;border:1px solid #cbd5e1;border-radius:.375rem;padding:.25rem;font-size:.75rem;"
                                            >
                                            <button type="submit" style="background:#b45309;color:#fff;border:0;border-radius:.375rem;padding:.25rem .5rem;font-size:.75rem;cursor:pointer;" title="Marcar como no asistida">
                                                No asistió
                                            </button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top:1rem;">
                {{ $appointments->links() }}
            </div>
        @endif
    </div>
@endsection
