<?php

namespace App\Policies;

use App\Models\Chat;
use App\Models\User;

class ChatPolicy
{
    public function view(User $user, Chat $chat): bool
    {
        return $this->isParticipant($user, $chat);
    }

    public function sendMessage(User $user, Chat $chat): bool
    {
        return $this->isParticipant($user, $chat);
    }

    public function readMessage(User $user, Chat $chat): bool
    {
        return $this->isParticipant($user, $chat);
    }

    public function isParticipant(User $user, Chat $chat): bool
    {
        return $user->id === $chat->client_id || $user->id === $chat->provider_id;
    }
}
