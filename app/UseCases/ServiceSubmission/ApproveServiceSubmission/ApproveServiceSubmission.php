<?php

namespace App\UseCases\ServiceSubmission\ApproveServiceSubmission;

use App\Enums\ServiceSubmissionStatus;
use App\Enums\ServiceSubmissionType;
use App\Exceptions\ServiceSubmissionVersionConflictException;
use App\Models\ServiceSubmission;
use App\Repositories\ServiceSubmissionRepository;
use App\Repositories\UserRepository;
use App\Telegram\Notifications\ApproveSubmission;
use App\UseCases\Service\Create\CreateService;
use App\UseCases\Service\Create\CreateServiceInput;
use App\UseCases\Service\Update\UpdateService;
use App\UseCases\Service\Update\UpdateServiceInput;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ApproveServiceSubmission
{
    public function __construct(
        private readonly CreateService $createService,
        private readonly UpdateService $updateService,
        private readonly ServiceSubmissionRepository $serviceSubmissionRepository,
        private readonly ApproveSubmission $approveSubmission,
        private readonly UserRepository $userRepository,
    ) {}

    /**
     * @throws \Throwable
     */
    public function __invoke(ServiceSubmission $serviceSubmission, int $expectedVersion): void
    {
        $output = DB::transaction(function () use ($serviceSubmission, $expectedVersion) {
            $serviceSubmission = $this->serviceSubmissionRepository->getByIdForUpdate($serviceSubmission->id);

            if (! $serviceSubmission->status->canTransitionTo(ServiceSubmissionStatus::Approved)) {
                throw new \DomainException('Заявку в текущем статусе нельзя одобрить.');
            }

            if ($serviceSubmission->version !== $expectedVersion) {
                throw new ServiceSubmissionVersionConflictException;
            }

            /** @var list<int> $imageIds */
            $imageIds = $serviceSubmission->media
                ->pluck('id')
                ->values()
                ->all();

            if ($serviceSubmission->type === ServiceSubmissionType::Create) {
                $input = new CreateServiceInput($serviceSubmission->service_title, $serviceSubmission->description, $serviceSubmission->price, $serviceSubmission->category_id, $serviceSubmission->user_id, $imageIds);
                $serviceOutput = ($this->createService)($input);
            } else {
                $input = new UpdateServiceInput($serviceSubmission->service_id, $serviceSubmission->service_title, $serviceSubmission->description, $serviceSubmission->price, $serviceSubmission->category_id, $serviceSubmission->user_id, $imageIds);
                $serviceOutput = ($this->updateService)($input);
            }

            $this->serviceSubmissionRepository->markAsApproved($serviceSubmission, ServiceSubmissionStatus::Approved, $serviceOutput->id);

            return $serviceOutput;
        });

        $user = $this->userRepository->getById($serviceSubmission->user_id);

        try {
            $this->approveSubmission->handle($serviceSubmission->submission_title, $user->telegram_id, $output->id);
        } catch (\Throwable $exception) {
            Log::error($exception->getMessage());
        }
    }
}
