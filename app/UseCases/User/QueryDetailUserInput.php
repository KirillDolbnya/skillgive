<?php

namespace App\UseCases\User;

readonly class QueryDetailUserInput
{
    public function __construct(
        public int $id
    ) {}
}
