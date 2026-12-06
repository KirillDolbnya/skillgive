<?php

namespace App\UseCases\ServiceSubmission\Update;

readonly class UpdateServiceSubmissionOutput
{
    /**
     * @param  array{id: int, title: string}|null  $service
     * @param  array{id: int, name: string}  $category
     * @param  array<int, array{id: int, sort_order: int, url: string}>  $images
     */
    public function __construct(
        public int $id,
        public string $submissionTitle,
        public string $serviceTitle,
        public string $description,
        public int $price,
        public string $createdAt,
        public string $status,
        public ?array $service,
        public array $category,
        public ?array $images
    ) {}
}
