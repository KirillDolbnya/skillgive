<?php

namespace App\UseCases\IdempotencyKey\Delete;

readonly class DeleteIdempotencyKeyInput
{
    public function __construct(
        public int $id
    ) {}
}
