<?php

namespace App\Repositories;

use App\Models\Category;
use Illuminate\Support\Collection;

class CategoryRepository
{
    /**
     * @return Collection<int, Category>
     */
    public function getAll(): Collection
    {
        return Category::query()->get();
    }

    public function getById(int $id): ?Category
    {
        return Category::query()->find($id);
    }
}
