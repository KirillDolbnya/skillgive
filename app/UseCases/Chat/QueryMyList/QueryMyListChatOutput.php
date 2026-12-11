<?php

namespace App\UseCases\Chat\QueryMyList;

readonly class QueryMyListChatOutput
{
    /**
     * @param  array<int, array{
     *     id: int,
     *     companion: array{
     *         id: int,
     *         name: string,
     *     },
     *     service: array{
     *         id: int,
     *         title: string,
     *     },
     *     last_message: array{
     *         id: int,
     *         message: string,
     *         user_id: int,
     *         read_at: string|null,
     *         created_at: string|null,
     *     }|null,
     *     unread_count: int,
     * }>  $chats
     */
    public function __construct(
        public array $chats,
    ) {}
}
