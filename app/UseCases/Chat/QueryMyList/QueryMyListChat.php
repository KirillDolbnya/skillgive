<?php

namespace App\UseCases\Chat\QueryMyList;

use App\Models\Chat;
use App\Repositories\ChatRepository;

class QueryMyListChat
{
    public function __construct(
        private readonly ChatRepository $chatRepository,
    ) {}

    public function __invoke(): QueryMyListChatOutput
    {
        $authUser = auth('api')->user();

        $chats = $this->chatRepository->getUserChats($authUser->id);

        $chatData = $chats->map(function (Chat $chat) use ($authUser): array {
            $companion = $chat->client_id === $authUser->id ? $chat->provider : $chat->client;
            $service = $chat->service;
            $lastMessage = $chat->lastMessage;
            $unreadCount = (int) ($chat->unread_count ?? 0);

            return [
                'id' => $chat->id,
                'companion' => [
                    'id' => $companion->id,
                    'name' => $companion->name,
                ],
                'service' => [
                    'id' => $service->id,
                    'title' => $service->title,
                ],
                'last_message' => $lastMessage !== null ? [
                    'id' => $lastMessage->id,
                    'message' => $lastMessage->message,
                    'user_id' => $lastMessage->user_id,
                    'read_at' => $lastMessage->read_at?->toIsoString(),
                    'created_at' => $lastMessage->created_at->toIsoString(),
                ] : null,
                'unread_count' => $unreadCount,
            ];
        })->values()->all();

        return new QueryMyListChatOutput($chatData);
    }
}
