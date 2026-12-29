<?php

namespace App\Http\Controllers;

use App\Http\Requests\ManagePatientRequest;
use App\Models\Patient;
use App\Services\PatientService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PatientController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Patient::class);

        $archived = $request->boolean('archived');
        $search = trim((string) $request->query('search', ''));
        $escapedSearch = str_replace(
            ['!', '%', '_'],
            ['!!', '!%', '!_'],
            mb_strtolower($search),
        );

        $patients = Patient::withTrashed()
            ->when($archived, fn ($query) => $query->whereNotNull('deleted_at'))
            ->when(! $archived, fn ($query) => $query->whereNull('deleted_at'))
            ->when($search !== '', function ($query) use ($search, $escapedSearch): void {
                $query->where(function ($query) use ($search, $escapedSearch): void {
                    $phoneSearch = str_replace(
                        ['!', '%', '_'],
                        ['!!', '!%', '!_'],
                        $search,
                    );

                    $query->whereRaw("LOWER(first_name) LIKE ? ESCAPE '!'", ['%'.$escapedSearch.'%'])
                        ->orWhereRaw("LOWER(last_name) LIKE ? ESCAPE '!'", ['%'.$escapedSearch.'%'])
                        ->orWhereRaw("phone LIKE ? ESCAPE '!'", ['%'.$phoneSearch.'%'])
                        ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '!'", ['%'.$escapedSearch.'%']);
                });
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(20)
            ->withQueryString();

        return view('patients.index', [
            'patients' => $patients,
            'search' => $search,
            'archived' => $archived,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Patient::class);

        return view('patients.create');
    }

    public function store(ManagePatientRequest $request): RedirectResponse
    {
        $patient = new Patient;
        $patient->fill($request->validated());
        $patient->clinic_id = $request->user()->clinic_id;
        $patient->save();

        return redirect()->route('patients.index')->with('status', 'Paciente registrado.');
    }

    public function edit(Request $request, int $patient): View
    {
        $patient = Patient::withoutGlobalScopes()->withTrashed()->whereKey($patient)->firstOrFail();
        Gate::authorize('update', $patient);
        abort_if($patient->trashed(), 404);

        return view('patients.edit', ['patient' => $patient]);
    }

    public function update(ManagePatientRequest $request, int $patient): RedirectResponse
    {
        $patient = Patient::withoutGlobalScopes()->withTrashed()->whereKey($patient)->firstOrFail();
        abort_if($patient->trashed(), 404);
        $patient->update($request->validated());

        return redirect()->route('patients.index')->with('status', 'Paciente actualizado.');
    }

    public function archive(Request $request, int $patientId, PatientService $service): RedirectResponse
    {
        $patient = Patient::withTrashed()
            ->whereKey($patientId)
            ->where('clinic_id', $request->user()->clinic_id)
            ->firstOrFail();
        Gate::authorize('delete', $patient);

        try {
            $service->archive((int) $request->user()->clinic_id, $patientId);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()->route('patients.index')->with('status', 'Paciente archivado.');
    }

    public function restore(Request $request, int $patientId, PatientService $service): RedirectResponse
    {
        $patient = Patient::withTrashed()
            ->whereKey($patientId)
            ->where('clinic_id', $request->user()->clinic_id)
            ->firstOrFail();
        Gate::authorize('restore', $patient);

        $service->restore((int) $request->user()->clinic_id, $patientId);

        return redirect()->route('patients.index', ['archived' => 1])
            ->with('status', 'Paciente restaurado.');
    }
}
