<?php

namespace App\UseCases\IdempotencyKey\QueryDetail;

readonly class QueryDetailIdempotencyKeyOutput
{
    public function __construct(
        public int $responseStatus,
        public string $responseBody
    ) {}
}
