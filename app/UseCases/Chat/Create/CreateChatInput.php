<?php

namespace App\UseCases\Chat\Create;

readonly class CreateChatInput
{
    public function __construct(
        public int $clientId,
        public int $providerId,
        public int $serviceId,
    ) {}
}
