<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AppointmentCompletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_receptionist_can_complete_an_active_appointment(): void
    {
        [$clinic, $receptionist, $doctor, $patient, $appointment] = $this->appointmentContext();

        $response = $this->actingAs($receptionist)->put(
            "/appointments/{$appointment->id}/complete",
            ['cancellation_note' => 'Paciente atendido correctamente.']
        );

        $response->assertRedirect(route('appointments.index'));
        $response->assertSessionHas('status', 'Cita completada correctamente.');
        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'clinic_id' => $clinic->id,
            'status' => 'completed',
            'cancellation_note' => 'Paciente atendido correctamente.',
        ]);
    }

    public function test_receptionist_can_mark_an_active_appointment_as_no_show(): void
    {
        [$clinic, $receptionist, $doctor, $patient, $appointment] = $this->appointmentContext();

        $response = $this->actingAs($receptionist)->put(
            "/appointments/{$appointment->id}/no-show",
            ['cancellation_note' => 'El paciente no se presentó.']
        );

        $response->assertRedirect(route('appointments.index'));
        $response->assertSessionHas('status', 'Cita marcada como no asistida.');
        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'clinic_id' => $clinic->id,
            'status' => 'no_show',
            'cancellation_note' => 'El paciente no se presentó.',
        ]);
    }

    public function test_completion_note_is_optional(): void
    {
        [$clinic, $receptionist, , , $appointment] = $this->appointmentContext();

        $this->actingAs($receptionist)
            ->put("/appointments/{$appointment->id}/complete")
            ->assertRedirect(route('appointments.index'));

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'completed',
            'cancellation_note' => null,
        ]);
    }

    public function test_no_show_note_is_optional(): void
    {
        [$clinic, $receptionist, , , $appointment] = $this->appointmentContext();

        $this->actingAs($receptionist)
            ->put("/appointments/{$appointment->id}/no-show")
            ->assertRedirect(route('appointments.index'));

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'no_show',
            'cancellation_note' => null,
        ]);
    }

    public function test_appointment_list_exposes_optional_note_fields_for_completion_actions(): void
    {
        [, $receptionist] = $this->appointmentContext();

        $response = $this->actingAs($receptionist)->get('/appointments');

        $response->assertOk()
            ->assertSee('aria-label="Nota de completación (opcional)"', false)
            ->assertSee('aria-label="Nota de no asistencia (opcional)"', false)
            ->assertSee('maxlength="500"', false);

        $this->assertSame(2, substr_count($response->getContent(), 'name="cancellation_note"'));
    }

    public function test_doctor_can_complete_own_assigned_appointment(): void
    {
        [$clinic, , $doctor, $patient, $appointment] = $this->appointmentContext();

        $this->actingAs($doctor)
            ->put("/appointments/{$appointment->id}/complete")
            ->assertRedirect(route('appointments.index'));

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'completed',
        ]);
    }

    public function test_doctor_can_mark_own_assigned_appointment_as_no_show(): void
    {
        [$clinic, , $doctor, $patient, $appointment] = $this->appointmentContext();

        $this->actingAs($doctor)
            ->put("/appointments/{$appointment->id}/no-show")
            ->assertRedirect(route('appointments.index'));

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'no_show',
        ]);
    }

    public function test_doctor_cannot_complete_another_doctor_appointment(): void
    {
        [$clinic, , $doctor, $patient, $appointment] = $this->appointmentContext();
        $otherDoctor = User::factory()->doctor()->for($clinic)->create();

        $this->actingAs($otherDoctor)
            ->put("/appointments/{$appointment->id}/complete")
            ->assertForbidden();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'scheduled',
        ]);
    }

    public function test_doctor_cannot_mark_another_doctor_appointment_as_no_show(): void
    {
        [$clinic, , $doctor, $patient, $appointment] = $this->appointmentContext();
        $otherDoctor = User::factory()->doctor()->for($clinic)->create();

        $this->actingAs($otherDoctor)
            ->put("/appointments/{$appointment->id}/no-show")
            ->assertForbidden();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'scheduled',
        ]);
    }

    public function test_user_from_another_clinic_cannot_complete_or_no_show(): void
    {
        [$clinic, , , , $appointment] = $this->appointmentContext();
        $otherClinic = Clinic::factory()->create();
        $otherReceptionist = User::factory()->receptionist()->for($otherClinic)->create();

        $this->actingAs($otherReceptionist)
            ->put("/appointments/{$appointment->id}/complete")
            ->assertNotFound();

        $this->actingAs($otherReceptionist)
            ->put("/appointments/{$appointment->id}/no-show")
            ->assertNotFound();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'scheduled',
        ]);
    }

    #[DataProvider('terminalStatuses')]
    public function test_terminal_appointments_cannot_be_completed(string $status): void
    {
        [, $receptionist, , , $appointment] = $this->appointmentContext($status);

        $this->actingAs($receptionist)
            ->put("/appointments/{$appointment->id}/complete")
            ->assertForbidden();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => $status,
        ]);
    }

    #[DataProvider('terminalStatuses')]
    public function test_terminal_appointments_cannot_be_marked_as_no_show(string $status): void
    {
        [, $receptionist, , , $appointment] = $this->appointmentContext($status);

        $this->actingAs($receptionist)
            ->put("/appointments/{$appointment->id}/no-show")
            ->assertForbidden();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => $status,
        ]);
    }

    public function test_completion_note_is_limited_to_500_characters(): void
    {
        [, $receptionist, , , $appointment] = $this->appointmentContext();

        $this->actingAs($receptionist)
            ->put("/appointments/{$appointment->id}/complete", [
                'cancellation_note' => str_repeat('a', 501),
            ])
            ->assertSessionHasErrors('cancellation_note');

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'scheduled',
            'cancellation_note' => null,
        ]);
    }

    public function test_no_show_note_is_limited_to_500_characters(): void
    {
        [, $receptionist, , , $appointment] = $this->appointmentContext();

        $this->actingAs($receptionist)
            ->put("/appointments/{$appointment->id}/no-show", [
                'cancellation_note' => str_repeat('a', 501),
            ])
            ->assertSessionHasErrors('cancellation_note');

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'scheduled',
            'cancellation_note' => null,
        ]);
    }

    public function test_guest_users_are_blocked_from_completion_and_no_show(): void
    {
        $appointment = Appointment::factory()->create();

        $this->put("/appointments/{$appointment->id}/complete")
            ->assertRedirect(route('login'));

        $this->put("/appointments/{$appointment->id}/no-show")
            ->assertRedirect(route('login'));
    }

    public function test_completing_an_appointment_releases_the_slot(): void
    {
        [$clinic, $receptionist, $doctor, $patient, $appointment] = $this->appointmentContext();

        $this->actingAs($receptionist)
            ->put("/appointments/{$appointment->id}/complete")
            ->assertRedirect(route('appointments.index'));

        // Una vez completada, se puede crear otra cita en el mismo horario
        $this->actingAs($receptionist)->post('/appointments', [
            'patient_id' => $patient->id,
            'user_id' => $doctor->id,
            'start_time' => $appointment->start_time->format('Y-m-d\TH:i'),
            'duration_minutes' => 30,
            'reason' => 'Nueva reserva tras completar',
        ])->assertRedirect(route('appointments.index'));

        $this->assertDatabaseCount('appointments', 2);
    }

    public function test_marking_no_show_releases_the_slot(): void
    {
        [$clinic, $receptionist, $doctor, $patient, $appointment] = $this->appointmentContext();

        $this->actingAs($receptionist)
            ->put("/appointments/{$appointment->id}/no-show")
            ->assertRedirect(route('appointments.index'));

        // Una vez marcada como no-show, se puede crear otra cita en el mismo horario
        $this->actingAs($receptionist)->post('/appointments', [
            'patient_id' => $patient->id,
            'user_id' => $doctor->id,
            'start_time' => $appointment->start_time->format('Y-m-d\TH:i'),
            'duration_minutes' => 30,
            'reason' => 'Nueva reserva tras no-show',
        ])->assertRedirect(route('appointments.index'));

        $this->assertDatabaseCount('appointments', 2);
    }

    public static function terminalStatuses(): array
    {
        return [
            'cancelled' => ['cancelled'],
            'completed' => ['completed'],
            'no show' => ['no_show'],
        ];
    }

    private function appointmentContext(string $status = 'scheduled'): array
    {
        $clinic = Clinic::factory()->create();
        $receptionist = User::factory()->receptionist()->for($clinic)->create();
        $doctor = User::factory()->doctor()->for($clinic)->create();
        $patient = Patient::factory()->for($clinic)->create();
        $start = now()->addDays(2)->setTime(10, 0);
        $appointment = Appointment::factory()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'user_id' => $doctor->id,
            'start_time' => $start,
            'end_time' => $start->copy()->addMinutes(30),
            'status' => $status,
            'reason' => 'Consulta de control',
        ]);

        return [$clinic, $receptionist, $doctor, $patient, $appointment];
    }
}
