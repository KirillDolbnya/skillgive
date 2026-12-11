<?php

namespace App\UseCases\ServiceSubmission\Denied;

use App\Enums\ServiceSubmissionStatus;
use App\Exceptions\ServiceSubmissionVersionConflictException;
use App\Jobs\DeniedSubmissionJob;
use App\Models\ServiceSubmission;
use App\Repositories\ServiceRepository;
use App\Repositories\ServiceSubmissionRepository;
use Illuminate\Support\Facades\DB;

class DeniedServiceSubmission
{
    public function __construct(
        private readonly ServiceSubmissionRepository $serviceSubmissionRepository,
        private readonly ServiceRepository $serviceRepository,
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

            DB::afterCommit(static function () use ($serviceSubmission) {
                DeniedSubmissionJob::dispatch($serviceSubmission->id, $serviceSubmission->user_id);
            });
        });
    }
}
