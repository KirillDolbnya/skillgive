<?php

namespace App\UseCases\Category\QueryList;

readonly class QueryListCategoryOutput
{
    /**
     * @param  list<array{id: int, name: string}>  $categories
     */
    public function __construct(
        public array $categories
    ) {}
}
