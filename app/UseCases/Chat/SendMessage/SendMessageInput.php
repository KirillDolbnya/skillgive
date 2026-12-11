<?php

namespace App\UseCases\Chat\SendMessage;

readonly class SendMessageInput
{
    public function __construct(
        public int $chatId,
        public string $message,
        public ?int $replyTo
    ) {}
}
