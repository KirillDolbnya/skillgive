<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\ServiceSubmission;
use App\Models\User;

class ServiceSubmissionPolicy
{
    public function before(User|Admin $user): ?bool
    {
        return $user instanceof Admin ? true : null;
    }

    public function view(User $user, ServiceSubmission $serviceSubmission): bool
    {
        return $user->id === $serviceSubmission->user_id;
    }

    public function update(User $user, ServiceSubmission $serviceSubmission): bool
    {
        return $user->id === $serviceSubmission->user_id;
    }

    public function delete(User $user, ServiceSubmission $serviceSubmission): bool
    {
        return $user->id === $serviceSubmission->user_id;
    }
}
