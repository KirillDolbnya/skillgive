<?php

namespace App\UseCases\IdempotencyKey\Create;

use App\Models\IdempotencyKey;
use App\Repositories\IdempotencyKeyRepository;

class CreateIdempotencyKey
{
    public function __construct(
        private readonly IdempotencyKeyRepository $idempotencyKeyRepository,
    ) {}

    public function __invoke(CreateIdempotencyKeyInput $input): IdempotencyKey
    {
        return $this->idempotencyKeyRepository->create($input->userId, $input->operation, $input->idempotencyKey, $input->requestHash);
    }
}
