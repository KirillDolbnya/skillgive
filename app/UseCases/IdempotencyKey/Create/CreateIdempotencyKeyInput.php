<?php

namespace App\UseCases\IdempotencyKey\Create;

readonly class CreateIdempotencyKeyInput
{
    public function __construct(
        public int $userId,
        public string $idempotencyKey,
        public string $operation,
        public string $requestHash
    ) {}
}
