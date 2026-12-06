<?php

namespace App\Services;

use App\Exceptions\MediaLimitExceededException;

final class MediaLimitGuard
{
    const int MAX_IMAGES = 10;

    /**
     * @param  array<int>  $imageIds
     * @param  array<int>  $submissionImages
     * @param  array<int>  $serviceImages
     * @return list<int>
     *
     * @throws MediaLimitExceededException
     */
    public static function handle(array $imageIds = [], array $submissionImages = [], array $serviceImages = []): array
    {
        $uniqueSubmissionImageIds = array_diff($imageIds, $submissionImages);
        $uniqueImageIds = array_diff($uniqueSubmissionImageIds, $serviceImages);

        $totalImagesCount = count($uniqueImageIds) + count($submissionImages) + count($serviceImages);

        if ($totalImagesCount > self::MAX_IMAGES) {
            throw new MediaLimitExceededException;
        }

        return array_values($uniqueImageIds);
    }
}
