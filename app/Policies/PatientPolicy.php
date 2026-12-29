<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'receptionist'], true);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'receptionist'], true);
    }

    public function update(User $user, Patient $patient): bool
    {
        return $this->canManage($user, $patient);
    }

    public function delete(User $user, Patient $patient): bool
    {
        return $this->canManage($user, $patient);
    }

    public function restore(User $user, Patient $patient): bool
    {
        return $this->canManage($user, $patient);
    }

    private function canManage(User $user, Patient $patient): bool
    {
        return in_array($user->role, ['admin', 'receptionist'], true)
            && (int) $user->clinic_id === (int) $patient->clinic_id;
    }
}
