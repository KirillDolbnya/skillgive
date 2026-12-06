<?php

namespace App\UseCases\Service\QueryDetail;

readonly class QueryDetailServiceOutput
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
        public int $userId,
        public array $category,
        public array $images,
    ) {}
}
