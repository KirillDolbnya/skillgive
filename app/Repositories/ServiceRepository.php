<?php

namespace App\Repositories;

use App\Models\Service;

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
}
