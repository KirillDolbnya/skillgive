<?php

namespace App\UseCases\Service\Response;

readonly class ResponseServiceOutput
{
    public function __construct(
        public int $id,
        public int $serviceId,
        public int $clientId,
        public int $providerId,
        public int $chatId,
    ) {}
}
