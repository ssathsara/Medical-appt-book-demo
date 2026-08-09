<?php

namespace App\Policies;

use App\Models\Clinic;
use App\Models\User;

class ClinicPolicy
{
    public function manageSettings(User $user, Clinic $clinic): bool
    {
        if ($user->can('clinics.update')) {
            return true;
        }

        return $user->hasRole('practice_owner') && $clinic->owner_id === $user->id;
    }
}
