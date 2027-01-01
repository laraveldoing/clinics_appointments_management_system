@extends('layouts.app')

@section('title', 'Agenda')

@section('content')
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1rem;flex-wrap:wrap;">
            <div>
                <h1 style="font-size:1.25rem;font-weight:600;margin:0;">Agenda</h1>
                <p style="color:#475569;margin:.25rem 0 0;">
                    {{ $view === 'week'
                        ? $selectedDate->copy()->startOfWeek(\Illuminate\Support\Carbon::MONDAY)->format('d/m/Y').' - '.$selectedDate->copy()->endOfWeek(\Illuminate\Support\Carbon::SUNDAY)->format('d/m/Y')
                        : $selectedDate->format('d/m/Y') }}
                </p>
            </div>
            @can('create', \App\Models\Appointment::class)
                <a href="{{ route('appointments.create') }}" style="background:#0f172a;color:#fff;border-radius:.375rem;padding:.5rem .75rem;font-size:.875rem;font-weight:600;text-decoration:none;">
                    Nueva cita
                </a>
            @endcan
        </div>

        <form method="GET" action="{{ route('appointments.schedule') }}" style="display:flex;gap:.75rem;align-items:end;flex-wrap:wrap;margin-bottom:1rem;">
            <div>
                <label for="schedule-date" style="display:block;font-size:.875rem;font-weight:600;margin-bottom:.25rem;">Fecha</label>
                <input id="schedule-date" type="date" name="date" value="{{ $selectedDate->format('Y-m-d') }}" style="border:1px solid #cbd5e1;border-radius:.375rem;padding:.5rem;">
            </div>
            <div>
                <label for="schedule-view" style="display:block;font-size:.875rem;font-weight:600;margin-bottom:.25rem;">Vista</label>
                <select id="schedule-view" name="view" style="border:1px solid #cbd5e1;border-radius:.375rem;padding:.5rem;">
                    <option value="day" @selected($view === 'day')>Día</option>
                    <option value="week" @selected($view === 'week')>Semana</option>
                </select>
            </div>
            @if (auth()->user()->role !== 'doctor')
                <div>
                    <label for="schedule-doctor" style="display:block;font-size:.875rem;font-weight:600;margin-bottom:.25rem;">Médico</label>
                    <select id="schedule-doctor" name="doctor_id" style="border:1px solid #cbd5e1;border-radius:.375rem;padding:.5rem;">
                        <option value="">Todos</option>
                        @foreach ($doctors as $doctor)
                            <option value="{{ $doctor->id }}" @selected($selectedDoctorId === (int) $doctor->id)>{{ $doctor->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <button type="submit" style="min-height:40px;background:#1d4ed8;color:#fff;border:0;border-radius:.375rem;padding:.5rem .75rem;font-weight:600;">Mostrar</button>
        </form>

        <nav aria-label="Navegación de agenda" style="display:flex;gap:.5rem;margin-bottom:1rem;flex-wrap:wrap;">
            <a href="{{ route('appointments.schedule', ['date' => $previousDate->format('Y-m-d'), 'view' => $view, 'doctor_id' => $selectedDoctorId]) }}" style="min-height:40px;display:inline-flex;align-items:center;border:1px solid #cbd5e1;border-radius:.375rem;padding:.5rem .75rem;color:#1d4ed8;text-decoration:none;">Anterior</a>
            <a href="{{ route('appointments.schedule', ['date' => $today->format('Y-m-d'), 'view' => $view, 'doctor_id' => $selectedDoctorId]) }}" style="min-height:40px;display:inline-flex;align-items:center;border:1px solid #cbd5e1;border-radius:.375rem;padding:.5rem .75rem;color:#1d4ed8;text-decoration:none;">Hoy</a>
            <a href="{{ route('appointments.schedule', ['date' => $nextDate->format('Y-m-d'), 'view' => $view, 'doctor_id' => $selectedDoctorId]) }}" style="min-height:40px;display:inline-flex;align-items:center;border:1px solid #cbd5e1;border-radius:.375rem;padding:.5rem .75rem;color:#1d4ed8;text-decoration:none;">Siguiente</a>
        </nav>

        @php($totalAppointments = $days->sum(fn (array $day): int => $day['appointments']->count()))
        @if ($totalAppointments === 0)
            <p role="status" style="color:#475569;">No hay citas en el rango seleccionado.</p>
        @endif

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(18rem,1fr));gap:1rem;">
            @foreach ($days as $day)
                <section aria-labelledby="day-{{ $day['date']->format('Y-m-d') }}" style="border:1px solid #e2e8f0;border-radius:.5rem;overflow:hidden;">
                    <h2 id="day-{{ $day['date']->format('Y-m-d') }}" style="font-size:1rem;margin:0;padding:.75rem;background:#f8fafc;border-bottom:1px solid #e2e8f0;">
                        {{ $day['date']->translatedFormat('l d/m/Y') }}
                    </h2>
                    <div role="region" aria-label="Agenda del {{ $day['date']->format('d/m/Y') }}" tabindex="0" style="overflow:auto;max-height:32rem;">
                        <table style="width:100%;border-collapse:collapse;font-size:.875rem;">
                            <caption style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;">
                                Agenda del {{ $day['date']->format('d/m/Y') }}
                            </caption>
                            <thead>
                                <tr>
                                    <th scope="col" style="position:sticky;top:0;background:#fff;text-align:left;padding:.5rem;border-bottom:1px solid #e2e8f0;">Hora</th>
                                    <th scope="col" style="position:sticky;top:0;background:#fff;text-align:left;padding:.5rem;border-bottom:1px solid #e2e8f0;">Disponibilidad</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($day['slots'] as $slot)
                                    <tr style="border-bottom:1px solid #f1f5f9;">
                                        <th scope="row" style="padding:.5rem;white-space:nowrap;text-align:left;">{{ $slot['start']->format('H:i') }}–{{ $slot['end']->format('H:i') }}</th>
                                        <td style="padding:.5rem;">
                                            @if ($slot['status'] === 'free')
                                                <span style="color:#166534;">Libre</span>
                                            @else
                                                <span style="color:#991b1b;font-weight:600;">Ocupado</span>
                                                @foreach ($slot['appointments'] as $appointment)
                                                    <div style="margin-top:.25rem;">
                                                        {{ $appointment->patient?->full_name ?? 'Paciente no disponible' }}
                                                        — {{ $appointment->doctor?->name ?? 'Doctor no disponible' }}
                                                    </div>
                                                @endforeach
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @if ($day['out_of_hours']->isNotEmpty())
                            <div style="padding:.75rem;border-top:1px solid #e2e8f0;">
                                <strong>Fuera de horario asumido:</strong>
                                @foreach ($day['out_of_hours'] as $appointment)
                                    <div style="margin-top:.25rem;">
                                        {{ $appointment->start_time->format('H:i') }}–{{ $appointment->end_time->format('H:i') }}
                                        · {{ $appointment->patient?->full_name ?? 'Paciente no disponible' }}
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>
    </div>
@endsection
