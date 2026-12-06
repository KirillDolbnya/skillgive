<?php

namespace App\UseCases\Service\QueryList;

readonly class QueryListServiceInput
{
    public function __construct(
        public ?int $categoryId = null,
        public ?int $minPrice = null,
        public ?int $maxPrice = null,
        public ?string $search = null,
    ) {}
}
