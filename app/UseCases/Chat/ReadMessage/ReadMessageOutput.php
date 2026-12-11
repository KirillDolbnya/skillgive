<?php

namespace App\UseCases\Chat\ReadMessage;

readonly class ReadMessageOutput
{
    /**
     * @param  array<int, int>  $messageIds
     */
    public function __construct(
        public int $chatId,
        public array $messageIds,
        public string $readAt,
    ) {}
}
