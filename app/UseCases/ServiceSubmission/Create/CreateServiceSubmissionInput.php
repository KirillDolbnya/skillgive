<?php

namespace App\UseCases\ServiceSubmission\Create;

readonly class CreateServiceSubmissionInput
{
    /**
     * @param  list<int>|null  $images
     */
    public function __construct(
        public ?string $title,
        public ?string $description,
        public ?int $price,
        public ?int $categoryId,
        public ?int $serviceId = null,
        public ?array $images = null
    ) {}
}
