<?php

namespace App\Jobs;

use App\Repositories\ChatRepository;
use App\Repositories\UserRepository;
use App\Telegram\Notifications\ChatMessageNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SendChatMessageJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public readonly int $chatId,
        public readonly int $recipientId,
        public readonly int $senderId,
    ) {
        //
    }

    /**
     * Execute the job.
     *
     * @throws \Throwable
     */
    public function handle(ChatRepository $chatRepository, UserRepository $userRepository, ChatMessageNotification $notification): void
    {
        $chat = $chatRepository->getChatById($this->chatId);
        $sender = $userRepository->getById($this->senderId);
        $recipient = $userRepository->getById($this->recipientId);

        if ($chat === null || $recipient === null || $sender === null) {
            return;
        }

        $blocks = $userRepository->isBlock($sender->id, $recipient->id);

        if (! $blocks->isEmpty()) {
            return;
        }

        $unreadCount = $chatRepository->unreadMessageCount($chat->id, $sender->id);

        if ($unreadCount === 0) {
            return;
        }

        $lastMessage = $chatRepository->lastMessageId($chat->id, $sender->id);

        if ($lastMessage === null) {
            return;
        }

        if (! Cache::add("chat:{$chat->id}:msg:{$lastMessage}", true, now()->addHours(24))) {
            return;
        }

        try {
            $notification->handle($chat->id, $recipient->telegram_id, $unreadCount, $sender->name);
        } catch (\Throwable $exception) {
            Log::error('Failed to send Telegram notification about chat message', [
                'chat_id' => $this->chatId,
                'recipient_id' => $this->recipientId,
                'exception' => $exception,
            ]);

            Cache::delete("chat:{$chat->id}:msg:{$lastMessage}");

            throw $exception;
        }
    }
}
