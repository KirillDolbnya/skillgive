<?php

namespace App\Repositories;

use App\Models\Media;
use App\Models\Service;
use App\Models\ServiceSubmission;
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

    public function deleteById(int $mediaId): bool
    {
        return Media::query()->where('id', $mediaId)->delete();
    }

    public function getByIdWithSubmissionId(int $id, ServiceSubmission $submission): ?Media
    {
        return Media::query()->whereMorphedTo('mediable', $submission)->find($id);
    }

    public function getByIdWithServiceId(int $id, Service $service): ?Media
    {
        return Media::query()->whereMorphedTo('mediable', $service)->find($id);
    }
}
