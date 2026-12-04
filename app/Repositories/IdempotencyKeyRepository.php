<?php

namespace App\Repositories;

use App\Models\IdempotencyKey;

class IdempotencyKeyRepository
{
    public function get(int $userId, string $operation, string $key): ?IdempotencyKey
    {
        return IdempotencyKey::query()->where('user_id', $userId)->where('operation', $operation)->where('key', $key)->first();
    }

    public function create(int $userId, string $operation, string $key, string $requestHash): IdempotencyKey
    {
        return IdempotencyKey::create([
            'user_id' => $userId,
            'operation' => $operation,
            'key' => $key,
            'request_hash' => $requestHash,
        ]);
    }

    public function update(IdempotencyKey $idempotencyKey, int $responseStatus, string $responseBody): IdempotencyKey
    {
        $idempotencyKey->update([
            'response_status' => $responseStatus,
            'response_body' => $responseBody,
        ]);

        return $idempotencyKey;
    }

    public function delete(int $id): void
    {
        IdempotencyKey::query()->where('id', $id)->delete();
    }
}
