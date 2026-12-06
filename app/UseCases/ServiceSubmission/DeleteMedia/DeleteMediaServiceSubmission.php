<?php

namespace App\UseCases\ServiceSubmission\DeleteMedia;

use App\Enums\ServiceSubmissionStatus;
use App\Exceptions\MediaNotFoundException;
use App\Exceptions\ServiceSubmissionCannotBeDeletedMediaException;
use App\Exceptions\ServiceSubmissionNotFoundException;
use App\Repositories\MediaRepository;
use App\Repositories\ServiceSubmissionRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DeleteMediaServiceSubmission
{
    public function __construct(
        private readonly ServiceSubmissionRepository $serviceSubmissionRepository,
        private readonly MediaRepository $mediaRepository,
    ) {}

    /**
     * @throws \Throwable
     */
    public function __invoke(DeleteMediaServiceSubmissionInput $input): void
    {
        $mediaPath = null;

        DB::transaction(function () use ($input, &$mediaPath) {
            $user = auth('api')->user();

            $submission = $this->serviceSubmissionRepository->getByIdForUpdate($input->submissionId);

            if ($submission === null) {
                throw new ServiceSubmissionNotFoundException;
            }

            Gate::forUser($user)->authorize('view', $submission);

            if ($submission->status !== ServiceSubmissionStatus::Pending) {
                throw new ServiceSubmissionCannotBeDeletedMediaException;
            }

            $media = $this->mediaRepository->getByIdWithSubmissionId($input->mediaId, $submission);

            if ($media === null) {
                throw new MediaNotFoundException;
            }

            Gate::forUser($user)->authorize('delete', $media);

            $mediaPath = $media->file_path;
            $this->mediaRepository->deleteById($media->id);

            $this->serviceSubmissionRepository->versionIncrement($submission->id);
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
