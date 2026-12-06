<?php

namespace App\UseCases\Service\QueryDetail;

readonly class QueryDetailServiceInput
{
    public function __construct(
        public int $id
    ) {}
}
