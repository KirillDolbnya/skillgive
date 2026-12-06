<?php

namespace App\UseCases\Service\QueryMyList;

readonly class QueryMyListServiceOutput
{
    /**
     * @param array<int, array{
     *     id: int,
     *     title: string,
     *     description: string,
     *     price: int,
     *     is_locked: bool,
     *     category: array{
     *         id: int,
     *         name: string,
     *     },
     * }> $services
     */
    public function __construct(
        public array $services
    ) {}
}
