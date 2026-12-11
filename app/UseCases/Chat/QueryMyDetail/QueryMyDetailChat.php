<?php

namespace App\UseCases\Chat\QueryMyDetail;

use App\Models\Message;
use App\Models\UserBlock;
use App\Repositories\ChatRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\Gate;

class QueryMyDetailChat
{
    public function __construct(
        private readonly ChatRepository $chatRepository,
        private readonly UserRepository $userRepository,
    ) {}

    public function __invoke(QueryMyDetailChatInput $input): QueryMyDetailChatOutput
    {
        $authUser = auth('api')->user();

        $chat = $this->chatRepository->getUserChatWithRelation($input->chatId);

        Gate::forUser($authUser)->authorize('view', $chat);

        $companion = $chat->client_id === $authUser->id ? $chat->provider : $chat->client;
        $service = $chat->service;

        $blocks = $this->userRepository->isBlock($authUser->id, $companion->id);
        $isBlockedByMe = false;
        $isBlockedByCompanion = false;

        if (! $blocks->isEmpty()) {
            $isBlockedByMe = $blocks->contains(function (UserBlock $userBlock) use ($authUser, $companion): bool {
                return $userBlock->blocker_id === $authUser->id && $userBlock->blocked_id === $companion->id;
            });

            $isBlockedByCompanion = $blocks->contains(function (UserBlock $userBlock) use ($authUser, $companion): bool {
                return $userBlock->blocker_id === $companion->id && $userBlock->blocked_id === $authUser->id;
            });
        }

        $messages = $chat->messages->map(function (Message $message): array {
            $replyTo = $message->replyTo;

            return [
                'id' => $message->id,
                'message' => $message->message,
                'reply_to' => $replyTo !== null ? [
                    'id' => $replyTo->id,
                    'message' => $replyTo->message,
                    'user_id' => $replyTo->user_id,
                    'read_at' => $replyTo->read_at,
                    'created_at' => $replyTo->created_at,
                ] : null,
                'user_id' => $message->user_id,
                'read_at' => $message->read_at?->toIsoString(),
                'created_at' => $message->created_at->toIsoString(),
            ];
        })->values()->all();

        return new QueryMyDetailChatOutput(
            $chat->id,
            [
                'id' => $service->id,
                'title' => $service->title,
            ],
            [
                'id' => $companion->id,
                'name' => $companion->name,
            ],
            $messages,
            $isBlockedByMe,
            $isBlockedByCompanion
        );
    }
}
