<?php

namespace App\UseCases\IdempotencyKey\Update;

use App\Models\IdempotencyKey;

readonly class UpdateIdempotencyKeyInput
{
    public function __construct(
        public IdempotencyKey $idempotencyKey,
        public int $responseStatus,
        public string $responseBody
    ) {}
}
