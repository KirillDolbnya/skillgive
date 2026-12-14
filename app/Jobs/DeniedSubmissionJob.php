<?php

namespace App\Jobs;

use App\Repositories\ServiceSubmissionRepository;
use App\Repositories\UserRepository;
use App\Telegram\Notifications\DeniedSubmissionNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class DeniedSubmissionJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public int $submissionId,
        public int $userId,
    ) {
        //
    }

    /**
     * Execute the job.
     *
     * @throws \Throwable
     */
    public function handle(UserRepository $userRepository, ServiceSubmissionRepository $serviceSubmissionRepository, DeniedSubmissionNotification $deniedSubmissionNotification): void
    {

        $serviceSubmission = $serviceSubmissionRepository->getById($this->submissionId);
        $user = $userRepository->getById($this->userId);

        if ($serviceSubmission === null || $user === null) {
            return;
        }

        try {
            $deniedSubmissionNotification->handle($serviceSubmission->submission_title, $user->telegram_id, $serviceSubmission->id);
        } catch (\Throwable $exception) {
            Log::error('Telegram notification failed: application rejected', ['exception' => $exception]);

            throw $exception;
        }
    }
}
