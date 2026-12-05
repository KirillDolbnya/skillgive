<?php

namespace App\Repositories;

use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class MediaRepository
{
    public function create(string $path, int $userId, int $storeOrder): Media
    {
        return Media::query()->create([
            'file_path' => $path,
            'user_id' => $userId,
            'sort_order' => $storeOrder,
        ]);
    }

    /**
     * @param  array<int>  $mediaIds
     * @return Collection<int, Media>
     */
    public function getByIdsForUpdate(array $mediaIds): Collection
    {
        return Media::query()->whereIn('id', $mediaIds)->lockForUpdate()->get();
    }

    /**
     * @param  array<int>  $mediaIds
     */
    public function attachToModel(array $mediaIds, Model $model): int
    {
        return Media::query()->whereIn('id', $mediaIds)->update([
            'mediable_id' => $model->getKey(),
            'mediable_type' => $model->getMorphClass(),
        ]);
    }

    /**
     * @param  array<int>  $mediaIds
     */
    public function deleteByIds(array $mediaIds): bool
    {
        return Media::query()->whereIn('id', $mediaIds)->delete();
    }
}
