<?php

namespace App\UseCases\ServiceSubmission\Delete;

use App\Enums\ServiceSubmissionStatus;
use App\Exceptions\ServiceSubmissionCannotBeDeletedException;
use App\Exceptions\ServiceSubmissionNotFoundException;
use App\Repositories\MediaRepository;
use App\Repositories\ServiceRepository;
use App\Repositories\ServiceSubmissionRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DeleteServiceSubmission
{
    public function __construct(
        private readonly ServiceSubmissionRepository $serviceSubmissionRepository,
        private readonly ServiceRepository $serviceRepository,
        private readonly MediaRepository $mediaRepository,
    ) {}

    /**
     * @throws \Throwable
     */
    public function __invoke(DeleteServiceSubmissionInput $input): void
    {
        $imagesPath = [];

        DB::transaction(function () use ($input, &$imagesPath) {
            $user = auth('api')->user();

            $submission = $this->serviceSubmissionRepository->getByIdForUpdate($input->id);

            if ($submission === null) {
                throw new ServiceSubmissionNotFoundException;
            }

            Gate::forUser($user)->authorize('delete', $submission);

            if ($submission->status !== ServiceSubmissionStatus::Pending) {
                throw new ServiceSubmissionCannotBeDeletedException;
            }

            $serviceId = $submission->service_id;

            if ($serviceId !== null) {
                $service = $this->serviceRepository->getByIdForUpdate($serviceId);

                if ($service !== null) {
                    $this->serviceRepository->unlock($service);
                }
            }

            $images = $submission->media;
            $imageIds = $images->pluck('id')->toArray();

            $this->mediaRepository->deleteByIds($imageIds);

            $imagesPath = $images->pluck('file_path')->all();

            $this->serviceSubmissionRepository->delete($submission);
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
