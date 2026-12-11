<?php

namespace App\UseCases\Chat\SendMessage;

readonly class SendMessageOutput
{
    public function __construct(
        public int $chatId,
        public int $messageId,
        public int $userId,
        public string $message,
        public string $createdAt,
        public ?string $readAt,
        public ?int $replyTo
    ) {}
}
