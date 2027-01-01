<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AppointmentScheduleService
{
    public function build(User $user, ?string $date, string $view, ?int $doctorId): array
    {
        $selectedDate = $date
            ? Carbon::createFromFormat('Y-m-d', $date)->startOfDay()
            : Carbon::today();

        $view = $view === 'week' ? 'week' : 'day';

        if ($view === 'week') {
            $rangeStart = $selectedDate->copy()->startOfWeek(Carbon::MONDAY);
            $rangeEnd = $selectedDate->copy()->endOfWeek(Carbon::SUNDAY);
        } else {
            $rangeStart = $selectedDate->copy()->startOfDay();
            $rangeEnd = $selectedDate->copy()->endOfDay();
        }

        $doctors = collect();
        if ($user->role !== 'doctor') {
            $doctors = User::query()
                ->where('clinic_id', $user->clinic_id)
                ->where('role', 'doctor')
                ->orderBy('name')
                ->get();

            if ($doctorId !== null) {
                $selectedDoctor = $doctors->firstWhere('id', $doctorId);
                abort_unless($selectedDoctor !== null, 404);
            }
        } else {
            $doctorId = (int) $user->id;
        }

        $query = Appointment::query()
            ->with(['patient', 'doctor'])
            ->where('clinic_id', $user->clinic_id)
            ->where('start_time', '<=', $rangeEnd)
            ->where('end_time', '>=', $rangeStart);

        if ($doctorId !== null) {
            $query->where('user_id', $doctorId);
        }

        $appointments = $query->orderBy('start_time')->get();

        $days = collect();
        $cursor = $rangeStart->copy();
        $rangeEndDate = $rangeEnd->copy()->startOfDay();

        while ($cursor->lte($rangeEndDate)) {
            $dayStart = $cursor->copy()->startOfDay();
            $dayEnd = $cursor->copy()->endOfDay();
            $dayAppointments = $appointments->filter(
                fn (Appointment $appointment): bool => $this->appointmentStart($appointment)->lt($dayEnd)
                    && $this->appointmentEnd($appointment)->gt($dayStart)
            );

            $slots = $this->buildSlots($cursor->copy(), $dayAppointments);

            $outOfHours = $dayAppointments->filter(
                fn (Appointment $appointment): bool => $this->appointmentStart($appointment)->lt($cursor->copy()->setTime(8, 0))
                    || $this->appointmentEnd($appointment)->gt($cursor->copy()->setTime(18, 0))
            );

            $days->push([
                'date' => $cursor->copy(),
                'appointments' => $dayAppointments->values(),
                'slots' => $slots,
                'out_of_hours' => $outOfHours->values(),
            ]);

            $cursor->addDay();
        }

        $nextDate = $view === 'week'
            ? $selectedDate->copy()->addWeek()
            : $selectedDate->copy()->addDay();
        $previousDate = $view === 'week'
            ? $selectedDate->copy()->subWeek()
            : $selectedDate->copy()->subDay();

        return [
            'selectedDate' => $selectedDate,
            'view' => $view,
            'days' => $days,
            'doctors' => $doctors,
            'selectedDoctorId' => $doctorId,
            'previousDate' => $previousDate,
            'nextDate' => $nextDate,
            'today' => Carbon::today(),
        ];
    }

    private function buildSlots(Carbon $day, Collection $appointments): Collection
    {
        $slots = collect();
        $slotStart = $day->copy()->setTime(8, 0);
        $slotEnd = $day->copy()->setTime(18, 0);

        while ($slotStart->lt($slotEnd)) {
            $slotFinish = $slotStart->copy()->addMinutes(30);
            $busyAppointments = $appointments->filter(
                fn (Appointment $appointment): bool => in_array($appointment->status, ['scheduled', 'confirmed'], true)
                    && $this->appointmentStart($appointment)->lt($slotFinish)
                    && $this->appointmentEnd($appointment)->gt($slotStart)
            )->values();

            $slots->push([
                'start' => $slotStart->copy(),
                'end' => $slotFinish->copy(),
                'status' => $busyAppointments->isEmpty() ? 'free' : 'busy',
                'appointments' => $busyAppointments,
            ]);

            $slotStart = $slotFinish;
        }

        return $slots;
    }

    private function appointmentStart(Appointment $appointment): Carbon
    {
        return Carbon::parse((string) $appointment->getRawOriginal('start_time'));
    }

    private function appointmentEnd(Appointment $appointment): Carbon
    {
        return Carbon::parse((string) $appointment->getRawOriginal('end_time'));
    }
}
