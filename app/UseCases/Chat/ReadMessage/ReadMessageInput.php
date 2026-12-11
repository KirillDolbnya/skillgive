<?php

namespace App\UseCases\Chat\ReadMessage;

readonly class ReadMessageInput
{
    /**
     * @param  array<int, int>  $messageIds
     */
    public function __construct(
        public int $chatId,
        public array $messageIds,
    ) {}
}
