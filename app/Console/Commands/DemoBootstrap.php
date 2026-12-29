<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PDOException;

class DemoBootstrap extends Command
{
    private const BUSINESS_TABLES = [
        'clinics',
        'users',
        'patients',
        'appointments',
        'medical_records',
        'medical_record_attachments',
        'invoices',
        'invoice_items',
    ];

    private const DEMO_CLINIC_SLUG = 'public-demo';

    private const DEMO_BOOTSTRAP_MARKER = 'synthetic-public-demo-v1';

    private const ADMIN_EMAIL = 'admin@clinica.test';

    protected $signature = 'demo:bootstrap';

    protected $description = 'Safely initialize the synthetic public demo.';

    public function handle(): int
    {
        $adminPassword = null;
        $alreadyInitialized = false;

        try {
            DB::connection()->getPdo();

            $clinic = $this->findDemoClinic();
            $alreadyInitialized = $clinic !== null;

            if ($clinic !== null && ! $this->hasDemoMarker($clinic)) {
                $this->error('Demo provisioning marker is missing. Bootstrap stopped before migrations.');

                return self::FAILURE;
            }

            if ($clinic !== null && ! $this->hasDemoAdmin($clinic->id)) {
                $this->error('Demo identity is incomplete. Bootstrap stopped before migrations.');

                return self::FAILURE;
            }

            if ($clinic !== null && $this->hasOtherClinics($clinic)) {
                $this->error('Demo database contains another clinic. Bootstrap stopped before migrations.');

                return self::FAILURE;
            }

            if ($alreadyInitialized && $this->hasPartialSchema()) {
                $this->error('Demo database schema is incomplete. Bootstrap stopped before migrations.');

                return self::FAILURE;
            }

            if (! $alreadyInitialized) {
                if ($this->hasBusinessData()) {
                    $this->error('Database contains application records without a demo identity. Bootstrap refused.');

                    return self::FAILURE;
                }

                if ($this->hasPartialSchema()) {
                    $this->error('Database contains an incomplete application schema. Bootstrap refused.');

                    return self::FAILURE;
                }

                $configuredPassword = config('demo.admin_password');

                if (! is_string($configuredPassword) || trim($configuredPassword) === '') {
                    $this->error('DEMO_ADMIN_PASSWORD is required to initialize a fresh demo database.');

                    return self::FAILURE;
                }

                $adminPassword = $configuredPassword;
            }
        } catch (InvalidArgumentException|PDOException) {
            $this->error('Database preflight failed. Bootstrap stopped before migrations.');

            return self::FAILURE;
        }

        if ($alreadyInitialized) {
            if ($this->call('migrate', ['--force' => true, '--no-interaction' => true]) !== self::SUCCESS) {
                $this->error('Database migrations failed. Demo bootstrap stopped.');

                return self::FAILURE;
            }

            $this->info('Demo is already initialized; fixtures were not changed.');

            return self::SUCCESS;
        }

        if ($this->call('migrate', ['--force' => true, '--no-interaction' => true]) !== self::SUCCESS) {
            $this->error('Database migrations failed. Demo bootstrap stopped.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($adminPassword): void {
            $this->seedDemo($adminPassword);
        });

        $this->info('Synthetic demo initialized.');

        return self::SUCCESS;
    }

    private function findDemoClinic(): ?Clinic
    {
        if (! Schema::hasTable('clinics')) {
            return null;
        }

        return Clinic::withTrashed()->where('slug', self::DEMO_CLINIC_SLUG)->first();
    }

    private function hasDemoMarker(Clinic $clinic): bool
    {
        $settings = $clinic->getAttribute('settings');

        return is_array($settings)
            && ($settings['demo_bootstrap'] ?? null) === self::DEMO_BOOTSTRAP_MARKER;
    }

    private function hasOtherClinics(Clinic $clinic): bool
    {
        return DB::table('clinics')->where('id', '!=', $clinic->id)->exists();
    }

    private function hasDemoAdmin(int|string $clinicId): bool
    {
        return Schema::hasTable('users')
            && DB::table('users')
                ->where('clinic_id', $clinicId)
                ->where('email', self::ADMIN_EMAIL)
                ->where('role', 'admin')
                ->exists();
    }

    private function hasBusinessData(): bool
    {
        foreach (self::BUSINESS_TABLES as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                return true;
            }
        }

        return false;
    }

    private function hasPartialSchema(): bool
    {
        if (Schema::hasTable('migrations') && DB::table('migrations')->exists()) {
            return false;
        }

        foreach (self::BUSINESS_TABLES as $table) {
            if (Schema::hasTable($table)) {
                return true;
            }
        }

        return false;
    }

    private function seedDemo(string $adminPassword): void
    {
        $clinic = Clinic::query()->create([
            'name' => 'Clínica de demostración',
            'slug' => self::DEMO_CLINIC_SLUG,
            'email' => self::ADMIN_EMAIL,
            'phone' => '000-000-0000',
            'address' => 'Dirección ficticia de demostración',
            'settings' => ['demo_bootstrap' => self::DEMO_BOOTSTRAP_MARKER],
        ]);

        User::query()->create([
            'clinic_id' => $clinic->id,
            'name' => 'Administración de demostración',
            'email' => self::ADMIN_EMAIL,
            'password' => $adminPassword,
            'role' => 'admin',
        ]);

        $doctors = [
            User::query()->create([
                'clinic_id' => $clinic->id,
                'name' => 'Profesional de demostración 1',
                'email' => 'doctor1@demo.invalid',
                'password' => Str::random(64),
                'role' => 'doctor',
            ]),
            User::query()->create([
                'clinic_id' => $clinic->id,
                'name' => 'Profesional de demostración 2',
                'email' => 'doctor2@demo.invalid',
                'password' => Str::random(64),
                'role' => 'doctor',
            ]),
        ];

        User::query()->create([
            'clinic_id' => $clinic->id,
            'name' => 'Recepción de demostración',
            'email' => 'recepcion@demo.invalid',
            'password' => Str::random(64),
            'role' => 'receptionist',
        ]);

        $patients = [];

        foreach (range(1, 4) as $number) {
            $patients[] = Patient::query()->create([
                'clinic_id' => $clinic->id,
                'first_name' => 'Paciente de demostración',
                'last_name' => sprintf('%03d', $number),
                'email' => "paciente{$number}@demo.invalid",
                'phone' => sprintf('000-000-%04d', $number),
                'birth_date' => sprintf('%04d-01-01', 1980 + $number),
                'gender' => 'other',
                'address' => "Dirección ficticia {$number}",
                'medical_history_summary' => null,
            ]);
        }

        foreach ($patients as $index => $patient) {
            $startTime = now()->addDays($index + 1)->setTime(9, 0);

            Appointment::query()->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient->id,
                'user_id' => $doctors[$index % 2]->id,
                'start_time' => $startTime,
                'end_time' => $startTime->copy()->addMinutes(30),
                'status' => 'scheduled',
                'reason' => 'Cita de demostración',
                'reminder_sent_at' => null,
            ]);
        }
    }
}
