<?php

namespace App\UseCases\Service\Update;

readonly class UpdateServiceInput
{
    /**
     * @param  list<int>|null  $images
     */
    public function __construct(
        public int $serviceId,
        public string $title,
        public string $description,
        public int $price,
        public int $category_id,
        public int $user_id,
        public ?array $images = null,
    ) {}
}
