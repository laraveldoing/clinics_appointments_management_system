<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/appointments/schedule')->assertRedirect(route('login'));
    }

    public function test_admin_sees_only_own_clinic_appointments_for_the_selected_day(): void
    {
        $ownClinic = Clinic::factory()->create();
        $otherClinic = Clinic::factory()->create();
        $admin = User::factory()->admin()->for($ownClinic)->create();
        $doctor = User::factory()->doctor()->for($ownClinic)->create();
        $otherDoctor = User::factory()->doctor()->for($otherClinic)->create();
        $patient = Patient::factory()->for($ownClinic)->create();
        $otherPatient = Patient::factory()->for($otherClinic)->create();

        Appointment::factory()->create([
            'clinic_id' => $ownClinic->id,
            'patient_id' => $patient->id,
            'user_id' => $doctor->id,
            'start_time' => '2027-01-15 09:00:00',
            'end_time' => '2027-01-15 09:30:00',
            'status' => 'confirmed',
        ]);
        Appointment::factory()->create([
            'clinic_id' => $otherClinic->id,
            'patient_id' => $otherPatient->id,
            'user_id' => $otherDoctor->id,
            'start_time' => '2027-01-15 10:00:00',
            'end_time' => '2027-01-15 10:30:00',
            'status' => 'scheduled',
        ]);

        $response = $this->actingAs($admin)->get('/appointments/schedule?date=2027-01-15&view=day');

        $response->assertOk();
        $response->assertSee($patient->full_name);
        $response->assertDontSee($otherPatient->full_name);
        $response->assertSee('09:00');
        $response->assertSee('15/01/2027');
    }

    public function test_doctor_only_sees_assigned_appointments(): void
    {
        $clinic = Clinic::factory()->create();
        $doctor = User::factory()->doctor()->for($clinic)->create();
        $colleague = User::factory()->doctor()->for($clinic)->create();
        $patient = Patient::factory()->for($clinic)->create(['first_name' => 'Propia', 'last_name' => 'Cita']);
        $otherPatient = Patient::factory()->for($clinic)->create(['first_name' => 'Otra', 'last_name' => 'Cita']);

        Appointment::factory()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'user_id' => $doctor->id,
            'start_time' => '2027-01-15 09:00:00',
            'end_time' => '2027-01-15 09:30:00',
            'status' => 'scheduled',
        ]);
        Appointment::factory()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $otherPatient->id,
            'user_id' => $colleague->id,
            'start_time' => '2027-01-15 10:00:00',
            'end_time' => '2027-01-15 10:30:00',
            'status' => 'confirmed',
        ]);

        $response = $this->actingAs($doctor)->get('/appointments/schedule?date=2027-01-15&view=day');

        $response->assertOk();
        $response->assertSee('Propia Cita');
        $response->assertDontSee('Otra Cita');
    }

    public function test_admin_can_filter_by_a_doctor_from_own_clinic(): void
    {
        $clinic = Clinic::factory()->create();
        $admin = User::factory()->admin()->for($clinic)->create();
        $doctor = User::factory()->doctor()->for($clinic)->create();
        $colleague = User::factory()->doctor()->for($clinic)->create();
        $ownPatient = Patient::factory()->for($clinic)->create(['first_name' => 'Ana', 'last_name' => 'Filtrada']);
        $otherPatient = Patient::factory()->for($clinic)->create(['first_name' => 'Bruno', 'last_name' => 'Oculto']);

        Appointment::factory()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $ownPatient->id,
            'user_id' => $doctor->id,
            'start_time' => '2027-01-15 09:00:00',
            'end_time' => '2027-01-15 09:30:00',
        ]);
        Appointment::factory()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $otherPatient->id,
            'user_id' => $colleague->id,
            'start_time' => '2027-01-15 10:00:00',
            'end_time' => '2027-01-15 10:30:00',
        ]);

        $response = $this->actingAs($admin)->get('/appointments/schedule?date=2027-01-15&view=day&doctor_id='.$doctor->id);

        $response->assertOk();
        $response->assertSee('Ana Filtrada');
        $response->assertDontSee('Bruno Oculto');
    }

    public function test_week_view_starts_on_monday_and_shows_only_selected_week(): void
    {
        $clinic = Clinic::factory()->create();
        $admin = User::factory()->admin()->for($clinic)->create();
        $doctor = User::factory()->doctor()->for($clinic)->create();
        $patient = Patient::factory()->for($clinic)->create(['first_name' => 'Semana', 'last_name' => 'Visible']);
        $outsidePatient = Patient::factory()->for($clinic)->create(['first_name' => 'Semana', 'last_name' => 'Oculta']);

        Appointment::factory()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'user_id' => $doctor->id,
            'start_time' => '2027-01-13 09:00:00',
            'end_time' => '2027-01-13 09:30:00',
        ]);
        Appointment::factory()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $outsidePatient->id,
            'user_id' => $doctor->id,
            'start_time' => '2027-01-20 09:00:00',
            'end_time' => '2027-01-20 09:30:00',
        ]);

        $response = $this->actingAs($admin)->get('/appointments/schedule?date=2027-01-15&view=week');

        $response->assertOk();
        $response->assertSee('11/01/2027');
        $response->assertSee('17/01/2027');
        $response->assertSee('Semana Visible');
        $response->assertDontSee('Semana Oculta');
    }

    public function test_inactive_statuses_do_not_mark_slots_busy(): void
    {
        $clinic = Clinic::factory()->create();
        $admin = User::factory()->admin()->for($clinic)->create();
        $doctor = User::factory()->doctor()->for($clinic)->create();
        $patient = Patient::factory()->for($clinic)->create(['first_name' => 'No', 'last_name' => 'Ocupante']);

        foreach (['cancelled', 'completed', 'no_show'] as $status) {
            Appointment::factory()->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient->id,
                'user_id' => $doctor->id,
                'start_time' => '2027-01-15 09:00:00',
                'end_time' => '2027-01-15 09:30:00',
                'status' => $status,
            ]);
        }

        $response = $this->actingAs($admin)->get('/appointments/schedule?date=2027-01-15&view=day');

        $response->assertOk();
        $response->assertSee('Libre');
        $response->assertDontSee('Ocupado');
    }

    public function test_overnight_out_of_hours_appointment_remains_visible(): void
    {
        $clinic = Clinic::factory()->create();
        $admin = User::factory()->admin()->for($clinic)->create();
        $doctor = User::factory()->doctor()->for($clinic)->create();
        $patient = Patient::factory()->for($clinic)->create([
            'first_name' => 'Turno',
            'last_name' => 'Nocturno',
        ]);

        Appointment::factory()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'user_id' => $doctor->id,
            'start_time' => '2027-01-15 23:30:00',
            'end_time' => '2027-01-16 01:00:00',
            'status' => 'confirmed',
        ]);

        $response = $this->actingAs($admin)->get('/appointments/schedule?date=2027-01-15&view=day');

        $response->assertOk();
        $response->assertSee('Fuera de horario asumido');
        $response->assertSee('Turno Nocturno');
        $response->assertSee('23:30–01:00');

        $nextDayResponse = $this->actingAs($admin)->get('/appointments/schedule?date=2027-01-16&view=day');

        $nextDayResponse->assertOk();
        $nextDayResponse->assertSee('Fuera de horario asumido');
        $nextDayResponse->assertSee('Turno Nocturno');
    }
}
