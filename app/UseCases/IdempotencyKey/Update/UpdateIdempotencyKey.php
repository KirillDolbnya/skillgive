<?php

namespace App\UseCases\IdempotencyKey\Update;

use App\Repositories\IdempotencyKeyRepository;

class UpdateIdempotencyKey
{
    public function __construct(
        private readonly IdempotencyKeyRepository $idempotencyKeyRepository
    ) {}

    public function __invoke(UpdateIdempotencyKeyInput $input): void
    {
        $this->idempotencyKeyRepository->update($input->idempotencyKey, $input->responseStatus, $input->responseBody);
    }
}
