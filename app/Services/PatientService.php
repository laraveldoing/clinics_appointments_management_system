<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Patient;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PatientService
{
    public function archive(int $clinicId, int $patientId): Patient
    {
        return DB::transaction(function () use ($clinicId, $patientId): Patient {
            $patient = Patient::withTrashed()
                ->whereKey($patientId)
                ->where('clinic_id', $clinicId)
                ->lockForUpdate()
                ->firstOrFail();

            $hasActiveAppointment = Appointment::query()
                ->where('clinic_id', $clinicId)
                ->where('patient_id', $patientId)
                ->whereIn('status', ['scheduled', 'confirmed'])
                ->lockForUpdate()
                ->exists();

            if ($hasActiveAppointment) {
                throw ValidationException::withMessages([
                    'patient' => 'No se puede archivar el paciente porque tiene citas programadas o confirmadas.',
                ]);
            }

            $patient->delete();

            return $patient;
        });
    }

    public function restore(int $clinicId, int $patientId): Patient
    {
        return DB::transaction(function () use ($clinicId, $patientId): Patient {
            $patient = Patient::withTrashed()
                ->whereKey($patientId)
                ->where('clinic_id', $clinicId)
                ->lockForUpdate()
                ->firstOrFail();

            $patient->restore();

            return $patient;
        });
    }
}
