<?php

namespace App\UseCases\IdempotencyKey\QueryDetail;

readonly class QueryDetailIdempotencyKeyInput
{
    public function __construct(
        public int $userId,
        public string $operation,
        public string $idempotencyKey,
        public string $requestHash
    ) {}
}
