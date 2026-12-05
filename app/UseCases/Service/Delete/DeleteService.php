<?php

namespace App\UseCases\Service\Delete;

use App\Exceptions\ServiceLockedException;
use App\Exceptions\ServiceNotFoundException;
use App\Models\ServiceSubmission;
use App\Repositories\MediaRepository;
use App\Repositories\ServiceRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DeleteService
{
    public function __construct(
        private readonly ServiceRepository $serviceRepository,
        private readonly MediaRepository $mediaRepository
    ) {}

    /**
     * @throws \Throwable
     */
    public function __invoke(DeleteServiceInput $input): void
    {
        $imagesPath = [];

        DB::transaction(function () use ($input, &$imagesPath) {
            $user = auth('api')->user();

            $service = $this->serviceRepository->getByIdForUpdate($input->id);

            if ($service === null) {
                throw new ServiceNotFoundException;
            }

            Gate::forUser($user)->authorize('delete', $service);

            if ($service->is_locked === true) {
                throw new ServiceLockedException;
            }

            $submissions = $service->serviceSubmissions;
            $submissionImages = $submissions->flatMap(fn (ServiceSubmission $submission) => $submission->media);

            $images = $service->media->concat($submissionImages);
            $imagesPath = $images->pluck('file_path')->toArray();
            $imageIds = $images->pluck('id')->toArray();

            $service->delete();

            $this->mediaRepository->deleteByIds($imageIds);
        });

        foreach ($imagesPath as $imagePath) {
            try {
                $deleteFile = Storage::disk('public')->delete($imagePath);

                if ($deleteFile === false) {
                    Log::error('Failed to delete image '.$imagePath);
                }
            } catch (\Throwable $exception) {
                Log::error('Failed to delete image '.$imagePath, ['exception' => $exception]);
            }
        }
    }
}
