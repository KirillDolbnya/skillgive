<?php

namespace App\Services;

use App\Dto\IdempotencyKey\IdempotencyContext;
use App\Exceptions\IdempotencyKeyReusedException;
use App\Exceptions\MissingIdempotencyKeyException;
use App\UseCases\IdempotencyKey\Create\CreateIdempotencyKey;
use App\UseCases\IdempotencyKey\Create\CreateIdempotencyKeyInput;
use App\UseCases\IdempotencyKey\Delete\DeleteIdempotencyKey;
use App\UseCases\IdempotencyKey\Delete\DeleteIdempotencyKeyInput;
use App\UseCases\IdempotencyKey\QueryDetail\QueryDetailIdempotencyKey;
use App\UseCases\IdempotencyKey\QueryDetail\QueryDetailIdempotencyKeyInput;
use App\UseCases\IdempotencyKey\Update\UpdateIdempotencyKey;
use App\UseCases\IdempotencyKey\Update\UpdateIdempotencyKeyInput;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class IdempotencyExecutor
{
    public function __construct(
        private readonly RequestHasher $requestHasher,
        private readonly CreateIdempotencyKey $createIdempotencyKey,
        private readonly UpdateIdempotencyKey $updateIdempotencyKey,
        private readonly QueryDetailIdempotencyKey $queryDetailIdempotencyKey,
        private readonly DeleteIdempotencyKey $deleteIdempotencyKey,
    ) {}

    /**
     * @throws MissingIdempotencyKeyException
     * @throws IdempotencyKeyReusedException
     */
    public function handle(IdempotencyContext $context): Response
    {
        $requestHash = $this->requestHasher->hash($context->body, $context->files);

        $queryDetailInput = new QueryDetailIdempotencyKeyInput($context->userId, $context->operation, $context->idempotencyKey, $requestHash);
        $queryDetailOutput = ($this->queryDetailIdempotencyKey)($queryDetailInput);

        if ($queryDetailOutput !== null) {
            return response($queryDetailOutput->responseBody, $queryDetailOutput->responseStatus)->header('Content-Type', 'application/json');
        }

        try {
            return DB::transaction(function () use ($context, $requestHash) {
                $createInput = new CreateIdempotencyKeyInput($context->userId, $context->idempotencyKey, $context->operation, $requestHash);
                $idempotencyKey = ($this->createIdempotencyKey)($createInput);

                $response = ($context->action)();

                if ($response->isSuccessful()) {
                    $updateInput = new UpdateIdempotencyKeyInput($idempotencyKey, $response->getStatusCode(), (string) $response->getContent());
                    ($this->updateIdempotencyKey)($updateInput);
                } else {
                    $deleteInput = new DeleteIdempotencyKeyInput($idempotencyKey->id);
                    ($this->deleteIdempotencyKey)($deleteInput);
                }

                return $response;
            });
        } catch (UniqueConstraintViolationException $e) {
            $queryDetailOutput = ($this->queryDetailIdempotencyKey)($queryDetailInput);

            if ($queryDetailOutput !== null) {
                return response($queryDetailOutput->responseBody, $queryDetailOutput->responseStatus)
                    ->header('Content-Type', 'application/json');
            }

            throw $e;
        }
    }
}
