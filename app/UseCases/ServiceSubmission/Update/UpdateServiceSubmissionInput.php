<?php

namespace App\UseCases\ServiceSubmission\Update;

readonly class UpdateServiceSubmissionInput
{
    /**
     * @param  list<int>|null  $images
     */
    public function __construct(
        public int $id,
        public ?string $title,
        public ?string $description,
        public ?int $price,
        public ?int $categoryId,
        public ?array $images,
    ) {}
}
