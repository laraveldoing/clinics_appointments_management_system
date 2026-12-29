<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_receptionist_can_list_search_create_and_update_patients(): void
    {
        $clinic = Clinic::factory()->create();
        $otherClinic = Clinic::factory()->create();
        $user = User::factory()->receptionist()->for($clinic)->create();
        Patient::factory()->for($clinic)->create([
            'first_name' => 'Ana',
            'last_name' => 'Rivas',
            'phone' => '555111',
        ]);
        Patient::factory()->for($otherClinic)->create([
            'first_name' => 'Ajena',
            'last_name' => 'Persona',
        ]);

        $this->actingAs($user)
            ->get('/patients?search=Ana')
            ->assertOk()
            ->assertSee('Ana')
            ->assertDontSee('Ajena');
        $this->actingAs($user)
            ->get('/patients?search=%')
            ->assertOk()
            ->assertDontSee('Ana');

        $this->actingAs($user)
            ->post('/patients', [
                'first_name' => 'Carlos',
                'last_name' => 'Díaz',
                'phone' => '555222',
                'email' => 'carlos@example.com',
                'birth_date' => '1990-01-01',
                'gender' => 'male',
                'address' => 'Calle Principal',
            ])
            ->assertRedirect();

        $patient = Patient::withoutGlobalScopes()->where('clinic_id', $clinic->id)
            ->where('first_name', 'Carlos')
            ->firstOrFail();

        $this->actingAs($user)
            ->put("/patients/{$patient->id}", [
                'first_name' => 'Carla',
                'last_name' => 'Díaz',
                'phone' => '555333',
                'email' => 'carla@example.com',
                'birth_date' => '1990-01-01',
                'gender' => 'female',
                'address' => 'Calle Nueva',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'clinic_id' => $clinic->id,
            'first_name' => 'Carla',
            'phone' => '555333',
        ]);
    }

    public function test_doctor_guest_and_foreign_clinic_user_cannot_manage_patients(): void
    {
        $clinic = Clinic::factory()->create();
        $otherClinic = Clinic::factory()->create();
        $patient = Patient::factory()->for($clinic)->create();
        $doctor = User::factory()->doctor()->for($clinic)->create();
        $foreign = User::factory()->receptionist()->for($otherClinic)->create();

        $this->get('/patients')->assertRedirect('/login');
        $this->actingAs($doctor)->get('/patients')->assertForbidden();
        $this->actingAs($foreign)->get("/patients/{$patient->id}/edit")->assertForbidden();
        $this->actingAs($doctor)
            ->post('/patients', [
                'first_name' => 'No',
                'last_name' => 'Permitido',
                'phone' => '000',
            ])
            ->assertForbidden();
    }

    public function test_archive_restores_and_blocks_active_appointments(): void
    {
        $clinic = Clinic::factory()->create();
        $user = User::factory()->admin()->for($clinic)->create();
        $doctor = User::factory()->doctor()->for($clinic)->create();
        $patient = Patient::factory()->for($clinic)->create();

        $active = Appointment::factory()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'user_id' => $doctor->id,
            'status' => 'scheduled',
        ]);

        $this->actingAs($user)
            ->post("/patients/{$patient->id}/archive")
            ->assertSessionHasErrors();

        $this->assertNull($patient->fresh()?->deleted_at);

        $active->update(['status' => 'completed']);

        $this->actingAs($user)
            ->post("/patients/{$patient->id}/archive")
            ->assertRedirect();

        $this->assertNotNull($patient->fresh()->deleted_at);

        $this->actingAs($user)
            ->post("/patients/{$patient->id}/restore")
            ->assertRedirect();

        $this->assertNull($patient->fresh()->deleted_at);
    }

    public function test_archived_patient_cannot_be_edited_directly(): void
    {
        $clinic = Clinic::factory()->create();
        $user = User::factory()->receptionist()->for($clinic)->create();
        $patient = Patient::factory()->for($clinic)->create();
        $patient->delete();

        $this->actingAs($user)
            ->get("/patients/{$patient->id}/edit")
            ->assertNotFound();

        $this->actingAs($user)
            ->put("/patients/{$patient->id}", [
                'first_name' => 'Cambiar',
                'last_name' => 'Archivado',
                'phone' => '000',
            ])
            ->assertNotFound();
    }

    public function test_clinical_summary_is_not_accepted_by_patient_requests(): void
    {
        $clinic = Clinic::factory()->create();
        $user = User::factory()->receptionist()->for($clinic)->create();

        $this->actingAs($user)
            ->post('/patients', [
                'first_name' => 'Privado',
                'last_name' => 'Paciente',
                'phone' => '555444',
                'medical_history_summary' => 'Información clínica no permitida',
            ])
            ->assertRedirect();

        $patient = Patient::withoutGlobalScopes()->where('clinic_id', $clinic->id)
            ->where('first_name', 'Privado')
            ->firstOrFail();

        $this->assertNull($patient->medical_history_summary);
    }
}
