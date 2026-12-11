<?php

namespace App\Broadcasting;

use App\Models\User;
use App\Repositories\ChatRepository;
use Illuminate\Support\Facades\Gate;

class ChatChannel
{
    public function __construct(
        private readonly ChatRepository $chatRepository,
    ) {}

    /**
     * Authenticate the user's access to the channel.
     *
     * @return bool|array<string, mixed>
     */
    public function join(User $user, int $chatId): array|bool
    {
        $chat = $this->chatRepository->getChatById($chatId);

        if ($chat === null) {
            return false;
        }

        Gate::forUser($user)->authorize('isParticipant', $chat);

        return [
            'id' => $user->id,
            'name' => $user->name,
        ];
    }
}
