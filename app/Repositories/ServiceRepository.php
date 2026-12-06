<?php

namespace App\Repositories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ServiceRepository
{
    public function create(string $title, string $description, int $price, int $categoryId, int $userId): Service
    {
        return Service::query()->create([
            'title' => $title,
            'description' => $description,
            'price' => $price,
            'category_id' => $categoryId,
            'user_id' => $userId,
        ]);
    }

    public function update(Service $service, string $title, string $description, int $price, int $categoryId): Service
    {
        $service->update([
            'title' => $title,
            'description' => $description,
            'price' => $price,
            'category_id' => $categoryId,
        ]);

        return $service;
    }

    public function getByIdForUpdate(int $id): ?Service
    {
        return Service::query()->where('id', $id)->lockForUpdate()->first();
    }

    public function lock(Service $service): Service
    {
        $service->update(['is_locked' => true]);

        return $service;
    }

    public function unlock(Service $service): Service
    {
        $service->update(['is_locked' => false]);

        return $service;
    }

    /**
     * @return LengthAwarePaginator<int, Service>
     */
    public function getAll(?int $categoryId = null, ?int $minPrice = null, ?int $maxPrice = null, ?string $search = null): LengthAwarePaginator
    {
        return Service::query()
            ->with(['category', 'user'])
            ->when($categoryId !== null, fn (Builder $query) => $query->where('category_id', $categoryId))
            ->when($minPrice !== null, fn (Builder $query) => $query->where('price', '>=', $minPrice))
            ->when($maxPrice !== null, fn (Builder $query) => $query->where('price', '<=', $maxPrice))
            ->when($search !== null && $search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('title', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })->orderByDesc('id')->paginate(15);
    }

    public function getById(int $id): ?Service
    {
        return Service::query()->with(['category', 'media', 'user'])->where('id', $id)->first();
    }

    /**
     * @return Collection<int, Service>
     */
    public function getAllByUserId(int $userId): Collection
    {
        return Service::query()->with('category')->where('user_id', $userId)->orderByDesc('id')->get();
    }

    public function getByIdWithUserId(int $serviceId, int $userId): ?Service
    {
        return Service::query()->with(['category', 'media'])->where('id', $serviceId)->where('user_id', $userId)->first();
    }
}
