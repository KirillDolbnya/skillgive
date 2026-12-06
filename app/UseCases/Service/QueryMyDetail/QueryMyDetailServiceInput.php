<?php

namespace App\UseCases\Service\QueryMyDetail;

readonly class QueryMyDetailServiceInput
{
    public function __construct(
        public int $serviceId
    ) {}
}
