<?php

namespace App\UseCases\Service\Create;

readonly class CreateServiceInput
{
    /**
     * @param  list<int>|null  $images
     */
    public function __construct(
        public string $title,
        public string $description,
        public int $price,
        public int $category_id,
        public int $user_id,
        public ?array $images = null,
    ) {}
}
