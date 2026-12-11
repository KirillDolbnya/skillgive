<?php

namespace App\UseCases\User\QueryDetail;

readonly class QueryDetailUserOutput
{
    /**
     * @param array<int, array{
     *     id: int,
     *     title: string,
     *     description: string,
     *     price: int,
     *     category: array{
     *         id: int,
     *         name: string,
     *     },
     *     is_responded: bool,
     *     response_id: int|null,
     * }> $services
     */
    public function __construct(
        public int $id,
        public string $name,
        public ?string $description,
        public array $services
    ) {}
}
