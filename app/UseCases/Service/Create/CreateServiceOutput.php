<?php

namespace App\UseCases\Service\Create;

readonly class CreateServiceOutput
{
    /**
     * @param  array{id: int, name: string}  $category
     * @param  array<int, array{id: int, sort_order: int, url: string}>|null  $images
     */
    public function __construct(
        public int $id,
        public string $title,
        public string $description,
        public int $price,
        public array $category,
        public ?array $images = null
    ) {}
}
