<?php

namespace App\UseCases\Chat\Create;

readonly class CreateChatOutput
{
    public function __construct(
        public int $chatId,
        public int $clientId,
        public int $providerId,
        public int $serviceId,
    ) {}
}
