<?php

namespace App\UseCases\User\QueryDetail;

readonly class QueryDetailUserInput
{
    public function __construct(
        public int $id
    ) {}
}
