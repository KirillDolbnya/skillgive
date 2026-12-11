<?php

namespace App\UseCases\Chat\QueryMyDetail;

readonly class QueryMyDetailChatInput
{
    public function __construct(
        public int $chatId
    ) {}
}
