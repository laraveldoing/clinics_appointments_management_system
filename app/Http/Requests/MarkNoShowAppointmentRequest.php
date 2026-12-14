<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use Illuminate\Foundation\Http\FormRequest;

class MarkNoShowAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $appointment = $this->route('appointment');

        return $appointment instanceof Appointment
            && ($this->user()?->can('markNoShow', $appointment) ?? false);
    }

    public function rules(): array
    {
        return [
            'cancellation_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'cancellation_note.max' => 'La nota de no asistencia no puede superar los 500 caracteres.',
        ];
    }

    public function attributes(): array
    {
        return [
            'cancellation_note' => 'nota de no asistencia',
        ];
    }
}
