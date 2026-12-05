<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\Service;
use App\Models\ServiceSubmission;
use App\Models\User;

class MediaPolicy
{
    public function view(User $user, Media $media): bool
    {
        return $user->id === $media->user_id;
    }

    public function delete(User $user, Media $media): bool
    {
        return $user->id === $media->user_id;
    }

    public function attach(User $user, Media $media, ?ServiceSubmission $serviceSubmission, ?Service $service): bool
    {
        if ($user->id !== $media->user_id) {
            return false;
        }

        if ($media->mediable_id === null) {
            return true;
        }

        if ($serviceSubmission !== null && $media->mediable_type === ServiceSubmission::class && $media->mediable_id === $serviceSubmission->id) {
            return true;
        }

        return $service !== null
            && $media->mediable_type === Service::class
            && $media->mediable_id === $service->id;
    }
}
