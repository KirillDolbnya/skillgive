<?php

namespace App\Repositories;

use App\Models\Chat;
use App\Models\Message;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class ChatRepository
{
    public function create(int $clientId, int $providerId, int $serviceId): Chat
    {
        $chat = Chat::query()->firstOrCreate([
            'client_id' => $clientId,
            'provider_id' => $providerId,
            'service_id' => $serviceId,
        ]);

        if ($chat->wasRecentlyCreated) {
            $chat->load('client', 'service');
        }

        return $chat;
    }

    /**
     * @return Collection<int, Chat>
     */
    public function getUserChats(int $userId): Collection
    {
        return Chat::query()
            ->where(function (Builder $query) use ($userId) {
                $query->where('client_id', $userId)->orWhere('provider_id', $userId);
            })
            ->with(['service', 'client', 'provider', 'lastMessage'])
            ->withCount(['messages as unread_count' => fn (Builder $query) => $query
                ->where('user_id', '!=', $userId)
                ->whereNull('read_at')])
            ->orderByRaw('COALESCE(last_message_at, created_at) DESC')
            ->get();
    }

    public function getUserChatWithRelation(int $chatId): ?Chat
    {
        return Chat::query()
            ->where('id', $chatId)
            ->with(['service', 'client', 'provider'])
            ->with(['messages' => fn (HasMany $query) => $query->with(['replyTo'])->orderBy('created_at', 'desc')])
            ->first();
    }

    public function updateLastMessageAt(Chat $chat, string $lastMessageAt): Chat
    {
        $chat->update(['last_message_at' => $lastMessageAt]);

        return $chat;
    }

    public function getChatById(int $chatId): ?Chat
    {
        return Chat::query()->find($chatId);
    }

    public function getMessageByIdWithChatId(int $messageId, int $chatId): ?Message
    {
        return Message::query()->where('chat_id', $chatId)->find($messageId);
    }

    public function sendMessage(int $userId, int $chatId, string $message, ?int $replyTo = null): Message
    {
        return Message::query()->create([
            'user_id' => $userId,
            'chat_id' => $chatId,
            'message' => $message,
            'reply_to_message_id' => $replyTo,
        ]);
    }

    public function unreadMessageCount(int $chatId, int $userId): int
    {
        return Message::query()
            ->where('chat_id', $chatId)
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->count();
    }

    public function lastMessageId(int $chatId, int $userId): ?int
    {
        return Message::query()
            ->where('chat_id', $chatId)
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->max('id');
    }

    /**
     * @param  array<int, int>  $messageIds
     * @return Collection<int, Message>
     */
    public function getMessageByIds(array $messageIds, int $chatId, int $excludeUserId): Collection
    {
        return Message::query()->where('chat_id', $chatId)->where('user_id', '!=', $excludeUserId)->whereNull('read_at')->whereIn('id', $messageIds)->get();
    }

    /**
     * @param  array<int, int>  $messageIds
     */
    public function maskAsReadMessages(array $messageIds, int $chatId, CarbonInterface $now): int
    {
        return Message::query()->where('chat_id', $chatId)->whereIn('id', $messageIds)->update(['read_at' => $now]);
    }
}
