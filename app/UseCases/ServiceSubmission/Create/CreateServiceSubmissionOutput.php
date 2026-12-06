<?php

namespace App\UseCases\ServiceSubmission\Create;

readonly class CreateServiceSubmissionOutput
{
    /**
     * @param  array{id: int, name: string}  $category
     * @param  array<int, array{id: int, sort_order: int, url: string}>  $images
     * @param  array{id: int, title: string}|null  $service
     */
    public function __construct(
        public int $id,
        public string $submissionTitle,
        public string $serviceTitle,
        public string $description,
        public int $price,
        public string $createdAt,
        public string $status,
        public array $category,
        public ?array $images = null,
        public ?array $service = null
    ) {}
}
