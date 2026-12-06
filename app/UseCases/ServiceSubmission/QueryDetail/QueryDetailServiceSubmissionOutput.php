<?php

namespace App\UseCases\ServiceSubmission\QueryDetail;

readonly class QueryDetailServiceSubmissionOutput
{
    /**
     * @param  array{
     *     id: int,
     *     title: string,
     *     description: string,
     *     price: int,
     * }|null  $service
     * @param  array{
     *     id: int,
     *     name: string,
     * }  $category
     * @param array<int, array{
     *     id: int,
     *     sort_order: int,
     *     url: string,
     * }>|null  $images
     */
    public function __construct(
        public int $id,
        public string $submissionTitle,
        public string $serviceTitle,
        public string $description,
        public int $price,
        public string $createdAt,
        public string $status,
        public ?string $rejection_reason,
        public ?array $service,
        public array $category,
        public ?array $images
    ) {}
}
