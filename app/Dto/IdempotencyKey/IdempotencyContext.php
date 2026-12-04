<?php

namespace App\Dto\IdempotencyKey;

use Symfony\Component\HttpFoundation\Response;

readonly class IdempotencyContext
{
    /**
     * @param  array<string, mixed>  $body
     * @param  array<string, mixed>  $files
     * @param  \Closure(): Response  $action
     */
    public function __construct(
        public int $userId,
        public string $idempotencyKey,
        public string $operation,
        public array $body,
        public array $files,
        public \Closure $action
    ) {}
}
