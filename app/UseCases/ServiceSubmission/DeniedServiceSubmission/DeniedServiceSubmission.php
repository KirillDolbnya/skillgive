<?php

namespace App\UseCases\ServiceSubmission\DeniedServiceSubmission;

use App\Enums\ServiceSubmissionStatus;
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
    public function __invoke(ServiceSubmission $serviceSubmission, string $rejectionReason): void
    {
        DB::transaction(function () use ($serviceSubmission, $rejectionReason) {
            $serviceSubmission = $this->serviceSubmissionRepository->getByIdForUpdate($serviceSubmission->id);

            if (! $serviceSubmission->status->canTransitionTo(ServiceSubmissionStatus::Denied)) {
                throw new \DomainException('Заявку в текущем статусе нельзя отклонить.');
            }

            $this->serviceSubmissionRepository->markAsDenied($serviceSubmission, ServiceSubmissionStatus::Denied, $rejectionReason);

            if ($serviceSubmission->service_id !== null) {
                $service = $this->serviceRepository->getByIdForUpdate($serviceSubmission->service_id);

                if ($service !== null) {
                    $this->serviceRepository->unlock($service);
                }
            }
        });
    }
}
