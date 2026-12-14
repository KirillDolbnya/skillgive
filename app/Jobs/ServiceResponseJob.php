<?php

namespace App\Jobs;

use App\Repositories\ChatRepository;
use App\Repositories\ServiceRepository;
use App\Repositories\UserRepository;
use App\Telegram\Notifications\RespondedServiceNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ServiceResponseJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public readonly int $chatId,
        public readonly int $serviceId,
        public readonly int $userId,
        public readonly int $respondedUserId,
    ) {
        //
    }

    /**
     * Execute the job.
     *
     * @throws \Throwable
     */
    public function handle(ServiceRepository $serviceRepository, ChatRepository $chatRepository, UserRepository $userRepository, RespondedServiceNotification $respondedService): void
    {
        $chat = $chatRepository->getChatById($this->chatId);
        $service = $serviceRepository->getById($this->serviceId);
        $user = $userRepository->getById($this->userId);
        $respondedUser = $userRepository->getById($this->respondedUserId);

        if ($chat === null || $service === null || $user === null || $respondedUser === null) {
            return;
        }

        $blocks = $userRepository->isBlock($respondedUser->id, $user->id);

        if (! $blocks->isEmpty()) {
            return;
        }

        try {
            $respondedService->handle($chat->id, $service->title, $user->telegram_id);
        } catch (\Throwable $exception) {
            Log::error('Failed to send Telegram notification about service response', ['exception' => $exception]);

            throw $exception;
        }
    }
}
