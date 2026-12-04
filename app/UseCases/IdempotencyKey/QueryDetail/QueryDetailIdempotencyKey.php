<?php

namespace App\UseCases\IdempotencyKey\QueryDetail;

use App\Exceptions\IdempotencyKeyReusedException;
use App\Repositories\IdempotencyKeyRepository;

class QueryDetailIdempotencyKey
{
    public function __construct(
        private readonly IdempotencyKeyRepository $idempotencyKeyRepository,
    ) {}

    /**
     * @throws IdempotencyKeyReusedException
     */
    public function __invoke(QueryDetailIdempotencyKeyInput $input): ?QueryDetailIdempotencyKeyOutput
    {
        $idempotencyModel = $this->idempotencyKeyRepository->get($input->userId, $input->operation, $input->idempotencyKey);

        if ($idempotencyModel === null) {
            return null;
        }

        if (! hash_equals($idempotencyModel->request_hash, $input->requestHash)) {
            throw new IdempotencyKeyReusedException;
        }

        return new QueryDetailIdempotencyKeyOutput($idempotencyModel->response_status, $idempotencyModel->response_body);
    }
}
