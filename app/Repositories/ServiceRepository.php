<?php

namespace App\Repositories;

use App\Models\Service;
use App\Models\ServiceResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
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
    public function getAll(?int $currentUserId = null, ?int $categoryId = null, ?int $minPrice = null, ?int $maxPrice = null, ?string $search = null): LengthAwarePaginator
    {
        return Service::query()
            ->with(['category', 'user'])
            ->when($currentUserId !== null, function (Builder $query) use ($currentUserId) {
                return $query->with([
                    'serviceResponses' => function (HasMany $q) use ($currentUserId) {
                        return $q->where('user_id', $currentUserId);
                    },
                ]);
            })
            ->when($currentUserId !== null, function (Builder $query) use ($currentUserId): void {
                $this->excludeBlockedUsers($query, $currentUserId);
            })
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

    /**
     * @param  Builder<Service>  $query
     */
    private function excludeBlockedUsers(Builder $query, int $authUserId): void
    {
        $query->whereNotExists(function (QueryBuilder $subQuery) use ($authUserId): void {
            $subQuery->selectRaw('1')
                ->from('user_blocks')
                ->where(function (QueryBuilder $q) use ($authUserId): void {
                    $q->whereColumn('user_blocks.blocked_id', 'services.user_id')
                        ->where('user_blocks.blocker_id', $authUserId);
                })
                ->orWhere(function (QueryBuilder $q) use ($authUserId): void {
                    $q->whereColumn('user_blocks.blocker_id', 'services.user_id')
                        ->where('user_blocks.blocked_id', $authUserId);
                });
        });
    }

    public function getById(int $id, ?int $currentUserId = null): ?Service
    {
        return Service::query()->with(['category', 'media', 'user'])->when($currentUserId !== null, function (Builder $query) use ($currentUserId) {
            $query->with([
                'serviceResponses' => function (HasMany $q) use ($currentUserId) {
                    return $q->where('user_id', $currentUserId);
                },
            ]);
        })->where('id', $id)->first();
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

    public function createServiceResponse(int $serviceId, int $userId): ServiceResponse
    {
        return ServiceResponse::query()->firstOrCreate([
            'service_id' => $serviceId,
            'user_id' => $userId,
        ]);
    }
}
