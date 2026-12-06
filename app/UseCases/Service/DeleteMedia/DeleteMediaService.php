<?php

namespace App\UseCases\Service\DeleteMedia;

use App\Exceptions\MediaNotFoundException;
use App\Exceptions\ServiceLockedException;
use App\Exceptions\ServiceNotFoundException;
use App\Repositories\MediaRepository;
use App\Repositories\ServiceRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DeleteMediaService
{
    public function __construct(
        private readonly ServiceRepository $serviceRepository,
        private readonly MediaRepository $mediaRepository
    ) {}

    /**
     * @throws \Throwable
     */
    public function __invoke(DeleteMediaServiceInput $input): void
    {
        $mediaPath = null;

        DB::transaction(function () use ($input, &$mediaPath) {
            $user = auth('api')->user();

            $service = $this->serviceRepository->getByIdForUpdate($input->serviceId);

            if ($service === null) {
                throw new ServiceNotFoundException;
            }

            Gate::forUser($user)->authorize('delete', $service);

            if ($service->is_locked === true) {
                throw new ServiceLockedException;
            }

            $media = $this->mediaRepository->getByIdWithServiceId($input->mediaId, $service);

            if ($media === null) {
                throw new MediaNotFoundException;
            }

            Gate::forUser($user)->authorize('delete', $media);

            $mediaPath = $media->file_path;
            $this->mediaRepository->deleteById($media->id);
        });

        if ($mediaPath !== null) {
            try {
                $deleteFile = Storage::disk('public')->delete($mediaPath);

                if ($deleteFile === false) {
                    Log::error('Failed to delete image '.$mediaPath);
                }
            } catch (\Exception $exception) {
                Log::error('Failed to delete image '.$mediaPath, ['exception' => $exception]);
            }
        }
    }
}
