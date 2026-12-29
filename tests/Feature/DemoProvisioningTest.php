<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class DemoProvisioningTest extends TestCase
{
    private ?string $databasePath = null;

    protected function setUp(): void
    {
        parent::setUp();

        $databasePath = tempnam(sys_get_temp_dir(), 'demo-bootstrap-');

        if ($databasePath === false) {
            throw new RuntimeException('Unable to create a temporary SQLite database file.');
        }

        $this->databasePath = $databasePath;

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $databasePath,
        ]);

        DB::purge('sqlite');
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');

        if ($this->databasePath !== null && is_file($this->databasePath)) {
            unlink($this->databasePath);
        }

        parent::tearDown();
    }

    public function test_missing_admin_password_fails_before_migrations(): void
    {
        config(['demo.admin_password' => null]);

        $this->artisan('demo:bootstrap')
            ->assertExitCode(Command::FAILURE);

        $this->assertFalse(Schema::hasTable('migrations'));
        $this->assertFalse(Schema::hasTable('users'));
    }

    public function test_whitespace_only_admin_password_fails_before_migrations(): void
    {
        config(['demo.admin_password' => " \t\n"]);

        $this->artisan('demo:bootstrap')
            ->assertExitCode(Command::FAILURE);

        $this->assertFalse(Schema::hasTable('migrations'));
        $this->assertFalse(Schema::hasTable('users'));
    }

    public function test_rejects_an_existing_business_database_before_migrations(): void
    {
        Schema::create('clinics', function (Blueprint $table): void {
            $table->id();
            $table->string('slug');
        });
        DB::table('clinics')->insert(['slug' => 'unrelated-clinic']);

        config(['demo.admin_password' => 'test-admin-password']);

        $this->artisan('demo:bootstrap')
            ->assertExitCode(Command::FAILURE);

        $this->assertFalse(Schema::hasTable('migrations'));
        $this->assertDatabaseHas('clinics', ['slug' => 'unrelated-clinic']);
        $this->assertDatabaseCount('clinics', 1);
    }

    public function test_rejects_a_partially_initialized_demo_before_migrations(): void
    {
        Schema::create('clinics', function (Blueprint $table): void {
            $table->id();
            $table->string('slug');
        });
        DB::table('clinics')->insert(['slug' => 'public-demo']);

        config(['demo.admin_password' => 'test-admin-password']);

        $this->artisan('demo:bootstrap')
            ->assertExitCode(Command::FAILURE);

        $this->assertFalse(Schema::hasTable('migrations'));
        $this->assertFalse(Schema::hasTable('users'));
        $this->assertDatabaseCount('clinics', 1);
    }

    public function test_rejects_a_demo_identity_without_a_migration_ledger(): void
    {
        Schema::create('clinics', function (Blueprint $table): void {
            $table->id();
            $table->string('slug');
        });
        $clinicId = DB::table('clinics')->insertGetId(['slug' => 'public-demo']);

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id');
            $table->string('email');
            $table->string('role');
        });
        DB::table('users')->insert([
            'clinic_id' => $clinicId,
            'email' => 'admin@clinica.test',
            'role' => 'admin',
        ]);

        config(['demo.admin_password' => 'test-admin-password']);

        $this->artisan('demo:bootstrap')
            ->assertExitCode(Command::FAILURE);

        $this->assertFalse(Schema::hasTable('migrations'));
        $this->assertDatabaseCount('clinics', 1);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_rejects_existing_demo_markers_with_business_data_but_no_provisioning_marker(): void
    {
        $this->artisan('migrate', ['--force' => true])
            ->assertExitCode(Command::SUCCESS);

        $clinic = Clinic::query()->create([
            'name' => 'Clínica previa',
            'slug' => 'public-demo',
            'email' => 'admin@clinica.test',
            'settings' => null,
        ]);
        $admin = User::query()->create([
            'clinic_id' => $clinic->id,
            'name' => 'Administración previa',
            'email' => 'admin@clinica.test',
            'password' => 'pre-existing-test-password',
            'role' => 'admin',
        ]);
        $patient = Patient::query()->create([
            'clinic_id' => $clinic->id,
            'first_name' => 'Paciente previo',
            'last_name' => 'Prueba',
            'email' => 'patient@sample.invalid',
            'phone' => '000-111-2222',
            'birth_date' => '1990-01-01',
            'gender' => 'other',
            'address' => 'Dirección ficticia previa',
        ]);

        config(['demo.admin_password' => 'test-admin-password']);

        $this->artisan('demo:bootstrap')
            ->assertExitCode(Command::FAILURE);

        $this->assertDatabaseCount('clinics', 1);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('patients', 1);
        $this->assertSame($admin->password, User::findOrFail($admin->id)->password);
        $this->assertDatabaseHas('patients', ['id' => $patient->id, 'email' => 'patient@sample.invalid']);
    }

    public function test_rejects_an_unreachable_database_without_provisioning(): void
    {
        config([
            'database.connections.sqlite.database' => $this->databasePath.'/missing/database.sqlite',
            'demo.admin_password' => 'test-admin-password',
        ]);
        DB::purge('sqlite');

        $this->artisan('demo:bootstrap')
            ->assertExitCode(Command::FAILURE);
    }

    public function test_initializes_demo_once_and_admin_can_sign_in_with_configured_password(): void
    {
        $adminPassword = 'one-time-test-admin-password';
        $staffPasswords = [
            'doctor1@demo.invalid' => 'generated-doctor-one-password',
            'doctor2@demo.invalid' => 'generated-doctor-two-password',
            'recepcion@demo.invalid' => 'generated-reception-password',
        ];
        config(['demo.admin_password' => $adminPassword]);

        Str::createRandomStringsUsingSequence(array_values($staffPasswords));

        try {
            $this->artisan('demo:bootstrap')
                ->assertExitCode(Command::SUCCESS);
        } finally {
            Str::createRandomStringsNormally();
        }

        $this->assertTrue(Schema::hasTable('clinics'), 'Bootstrap should apply migrations before seeding.');
        $this->assertSame(1, Clinic::where('slug', 'public-demo')->count());
        $this->assertSame(1, User::where('email', 'admin@clinica.test')->where('role', 'admin')->count());

        $admin = User::where('email', 'admin@clinica.test')->firstOrFail();
        $this->assertTrue(Hash::check($adminPassword, $admin->password));
        $this->assertSame('Administración de demostración', $admin->name);

        foreach ($staffPasswords as $email => $password) {
            $staffUser = User::where('email', $email)->firstOrFail();
            $this->assertTrue(Hash::check($password, $staffUser->password));
        }

        $response = $this->post('/login', [
            'email' => 'admin@clinica.test',
            'password' => $adminPassword,
        ]);

        $response->assertRedirect(route('appointments.index'));
        $this->assertAuthenticatedAs($admin);

        $this->assertSame(4, User::count());
        $this->assertSame(4, Clinic::firstOrFail()->patients()->count());
        $this->assertSame(4, Clinic::firstOrFail()->appointments()->count());
        $this->assertSame(0, DB::table('medical_records')->count());
        $this->assertSame(0, DB::table('medical_record_attachments')->count());
        $this->assertSame(0, Patient::query()->whereNotNull('medical_history_summary')->count());

        $clinic = Clinic::where('slug', 'public-demo')->firstOrFail();
        $this->assertSame('Clínica de demostración', $clinic->name);
        $this->assertSame('Dirección ficticia de demostración', $clinic->address);
        $this->assertSame(['demo_bootstrap' => 'synthetic-public-demo-v1'], $clinic->settings);
        $this->assertSame(
            ['doctor1@demo.invalid', 'doctor2@demo.invalid', 'recepcion@demo.invalid'],
            $clinic->users()->where('role', '!=', 'admin')->orderBy('email')->pluck('email')->all(),
        );
        $this->assertSame(
            ['Profesional de demostración 1', 'Profesional de demostración 2', 'Recepción de demostración'],
            $clinic->users()->where('role', '!=', 'admin')->orderBy('email')->pluck('name')->all(),
        );

        $patients = $clinic->patients()->orderBy('email')->get();
        $this->assertSame(
            ['paciente1@demo.invalid', 'paciente2@demo.invalid', 'paciente3@demo.invalid', 'paciente4@demo.invalid'],
            $patients->pluck('email')->all(),
        );
        $this->assertSame(['Paciente de demostración'], $patients->pluck('first_name')->unique()->values()->all());
        $this->assertSame(
            ['Dirección ficticia 1', 'Dirección ficticia 2', 'Dirección ficticia 3', 'Dirección ficticia 4'],
            $patients->pluck('address')->all(),
        );
        $this->assertSame(
            ['000-000-0001', '000-000-0002', '000-000-0003', '000-000-0004'],
            $patients->pluck('phone')->all(),
        );
        $this->assertSame(['Cita de demostración'], DB::table('appointments')->distinct()->pluck('reason')->all());

        foreach (User::where('role', '!=', 'admin')->get() as $staffUser) {
            $this->assertFalse(Hash::check('password', $staffUser->password));
        }

        $initialCounts = $this->businessTableCounts();
        $initialAdminHash = $admin->password;
        $initialClinicId = $clinic->id;
        $initialPatientIds = $patients->pluck('id')->all();
        $initialAppointmentIds = DB::table('appointments')->orderBy('id')->pluck('id')->all();
        config(['demo.admin_password' => null]);

        $this->artisan('demo:bootstrap')
            ->assertExitCode(Command::SUCCESS);

        $this->assertSame($initialCounts, $this->businessTableCounts());
        $this->assertSame($initialAdminHash, User::findOrFail($admin->id)->password);
        $this->assertSame($initialClinicId, Clinic::where('slug', 'public-demo')->value('id'));
        $this->assertSame(
            $initialPatientIds,
            Clinic::where('slug', 'public-demo')->firstOrFail()->patients()->orderBy('email')->pluck('id')->all(),
        );
        $this->assertSame($initialAppointmentIds, DB::table('appointments')->orderBy('id')->pluck('id')->all());

        $persistedClinic = Clinic::where('slug', 'public-demo')->firstOrFail();
        $this->assertSame('Clínica de demostración', $persistedClinic->name);
        $this->assertSame(
            ['Profesional de demostración 1', 'Profesional de demostración 2', 'Recepción de demostración'],
            $persistedClinic->users()->where('role', '!=', 'admin')->orderBy('email')->pluck('name')->all(),
        );
        $this->assertSame(
            ['Dirección ficticia 1', 'Dirección ficticia 2', 'Dirección ficticia 3', 'Dirección ficticia 4'],
            $persistedClinic->patients()->orderBy('email')->pluck('address')->all(),
        );
        $this->assertSame(['Cita de demostración'], DB::table('appointments')->distinct()->pluck('reason')->all());
    }

    public function test_rejects_an_initialized_demo_database_with_another_clinic(): void
    {
        config(['demo.admin_password' => 'test-admin-password']);

        $this->artisan('demo:bootstrap')
            ->assertExitCode(Command::SUCCESS);

        Clinic::query()->create([
            'name' => 'Otra clínica de prueba',
            'slug' => 'other-clinic',
            'email' => 'other@example.invalid',
        ]);

        $this->artisan('demo:bootstrap')
            ->assertExitCode(Command::FAILURE);

        $this->assertDatabaseCount('clinics', 2);
        $this->assertDatabaseCount('patients', 4);
    }

    /**
     * @return array<string, int>
     */
    private function businessTableCounts(): array
    {
        $tables = [
            'clinics',
            'users',
            'patients',
            'appointments',
            'medical_records',
            'medical_record_attachments',
            'invoices',
            'invoice_items',
        ];

        $counts = [];

        foreach ($tables as $table) {
            $counts[$table] = DB::table($table)->count();
        }

        return $counts;
    }
}
