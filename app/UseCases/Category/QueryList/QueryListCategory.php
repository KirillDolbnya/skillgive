<?php

namespace App\UseCases\Category\QueryList;

use App\Repositories\CategoryRepository;

class QueryListCategory
{
    public function __construct(
        private readonly CategoryRepository $categoryRepository,
    ) {}

    public function __invoke(): QueryListCategoryOutput
    {
        $categories = $this->categoryRepository->getAll();

        $categoriesData = $categories->map(function ($category) {
            return [
                'id' => $category->id,
                'name' => $category->name,
            ];
        })->all();

        $categoriesData = array_values($categoriesData);

        return new QueryListCategoryOutput($categoriesData);
    }
}
