<?php

namespace App\UseCases\Service\QueryList;

readonly class QueryListServiceOutput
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
     *     user: array{
     *          id: int,
     *          name: string,
     *      },
     *     is_responded: bool,
     *     response_id: int|null
     * }> $services
     */
    public function __construct(
        public array $services,
        public int $currentPage,
        public int $lastPage,
        public int $perPage,
        public int $total,
        public bool $hasMorePages
    ) {}
}
