<?php

namespace App\UseCases\IdempotencyKey\Delete;

use App\Repositories\IdempotencyKeyRepository;

class DeleteIdempotencyKey
{
    public function __construct(
        private readonly IdempotencyKeyRepository $idempotencyKeyRepository
    ) {}

    public function __invoke(DeleteIdempotencyKeyInput $input): void
    {
        $this->idempotencyKeyRepository->delete($input->id);
    }
}
