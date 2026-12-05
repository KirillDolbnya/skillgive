<?php

namespace App\UseCases\ServiceSubmission\DeniedServiceSubmission;

use App\Enums\ServiceSubmissionStatus;
use App\Exceptions\ServiceSubmissionVersionConflictException;
use App\Models\ServiceSubmission;
use App\Repositories\ServiceRepository;
use App\Repositories\ServiceSubmissionRepository;
use App\Repositories\UserRepository;
use App\Telegram\Notifications\DeniedSubmission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DeniedServiceSubmission
{
    public function __construct(
        private readonly ServiceSubmissionRepository $serviceSubmissionRepository,
        private readonly ServiceRepository $serviceRepository,
        private readonly DeniedSubmission $deniedSubmission,
        private readonly UserRepository $userRepository,
    ) {}

    /**
     * @throws \Throwable
     */
    public function __invoke(ServiceSubmission $serviceSubmission, string $rejectionReason, int $expectedVersion): void
    {
        DB::transaction(function () use ($serviceSubmission, $rejectionReason, $expectedVersion) {
            $serviceSubmission = $this->serviceSubmissionRepository->getByIdForUpdate($serviceSubmission->id);

            if (! $serviceSubmission->status->canTransitionTo(ServiceSubmissionStatus::Denied)) {
                throw new \DomainException('Заявку в текущем статусе нельзя отклонить.');
            }

            if ($serviceSubmission->version !== $expectedVersion) {
                throw new ServiceSubmissionVersionConflictException;
            }

            $this->serviceSubmissionRepository->markAsDenied($serviceSubmission, ServiceSubmissionStatus::Denied, $rejectionReason);

            if ($serviceSubmission->service_id !== null) {
                $service = $this->serviceRepository->getByIdForUpdate($serviceSubmission->service_id);

                if ($service !== null) {
                    $this->serviceRepository->unlock($service);
                }
            }

        });

        $user = $this->userRepository->getById($serviceSubmission->user_id);

        try {
            $this->deniedSubmission->handle($serviceSubmission->submission_title, $user->telegram_id, $serviceSubmission->id);
        } catch (\Throwable $exception) {
            Log::error($exception->getMessage());
        }
    }
}
