<?php

namespace App\UseCases\Chat\QueryMyDetail;

readonly class QueryMyDetailChatOutput
{
    /**
     * @param  array{id: int, title: string}  $service
     * @param  array{id: int, name: string}  $companion
     * @param  array<int, array{
     *     id: int,
     *     message: string,
     *     reply_to: array{
     *         id: int,
     *         message: string,
     *         user_id: int,
     *         read_at: string|null,
     *         created_at: string|null,
     *     }|null,
     *     user_id: int,
     *     read_at: string|null,
     *     created_at: string|null,
     * }>  $messages
     */
    public function __construct(
        public int $chatId,
        public array $service,
        public array $companion,
        public array $messages,
        public bool $isBlockedByMe,
        public bool $isBlockedByCompanion
    ) {}
}
