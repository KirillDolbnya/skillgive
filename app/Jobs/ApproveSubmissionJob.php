<?php

namespace App\Jobs;

use App\Repositories\ServiceRepository;
use App\Repositories\ServiceSubmissionRepository;
use App\Repositories\UserRepository;
use App\Telegram\Notifications\ApproveSubmissionNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ApproveSubmissionJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public readonly int $serviceId,
        public readonly int $submissionId,
        public readonly int $userId,
    ) {
        //
    }

    /**
     * Execute the job.
     *
     * @throws \Throwable
     */
    public function handle(ServiceRepository $serviceRepository, ServiceSubmissionRepository $serviceSubmissionRepository, UserRepository $userRepository, ApproveSubmissionNotification $approveSubmission): void
    {
        $service = $serviceRepository->getById($this->serviceId);
        $serviceSubmission = $serviceSubmissionRepository->getById($this->submissionId);
        $user = $userRepository->getById($this->userId);

        if ($service === null || $serviceSubmission === null || $user === null) {
            return;
        }

        try {
            $approveSubmission->handle($serviceSubmission->submission_title, $user->telegram_id, $service->id);
        } catch (\Throwable $exception) {
            Log::error('Failed to send Telegram notification for confirmed application', ['exception' => $exception]);

            throw $exception;
        }
    }
}
