<?php

namespace App\Http\Requests;

use App\Models\Patient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ManagePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->isMethod('POST')) {
            return Gate::allows('create', Patient::class);
        }

        $patient = $this->route('patient');
        if (! $patient instanceof Patient) {
            $patient = Patient::withoutGlobalScopes()->withTrashed()->find((int) $patient);
        }

        return $patient !== null && Gate::allows('update', $patient);
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'address' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'first_name' => 'nombre',
            'last_name' => 'apellidos',
            'phone' => 'teléfono',
            'email' => 'correo',
            'birth_date' => 'fecha de nacimiento',
            'gender' => 'género',
            'address' => 'dirección',
        ];
    }
}
