<?php

namespace App\UseCases\Service\QueryMyDetail;

readonly class QueryMyDetailServiceOutput
{
    /**
     * @param  array{id: int, name: string}  $category
     * @param  array<int, array{id: int, sort_order: int, url: string}>  $images
     */
    public function __construct(
        public int $id,
        public string $title,
        public string $description,
        public int $price,
        public bool $isLocked,
        public array $category,
        public array $images
    ) {}
}
