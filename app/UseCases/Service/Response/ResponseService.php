<?php

namespace App\UseCases\Service\Response;

use App\Exceptions\CannotRespondToOwnServiceException;
use App\Exceptions\ServiceNotFoundException;
use App\Exceptions\UserBlockedException;
use App\Jobs\ServiceResponseJob;
use App\Models\UserBlock;
use App\Repositories\ServiceRepository;
use App\Repositories\UserRepository;
use App\UseCases\Chat\Create\CreateChat;
use App\UseCases\Chat\Create\CreateChatInput;
use Illuminate\Support\Facades\DB;

class ResponseService
{
    public function __construct(
        private readonly ServiceRepository $serviceRepository,
        private readonly CreateChat $createChat,
        private readonly UserRepository $userRepository,
    ) {}

    /**
     * @throws \Throwable
     */
    public function __invoke(ResponseServiceInput $input): ResponseServiceOutput
    {
        return DB::transaction(function () use ($input) {
            $authUser = auth('api')->user();

            $service = $this->serviceRepository->getByIdForUpdate($input->serviceId);

            if ($service === null) {
                throw new ServiceNotFoundException;
            }

            $blocks = $this->userRepository->isBlock($authUser->id, $service->user_id);

            if (! $blocks->isEmpty()) {
                $isBlockedByMe = $blocks->contains(function (UserBlock $userBlock) use ($authUser, $service): bool {
                    return $userBlock->blocker_id === $authUser->id && $userBlock->blocked_id === $service->user_id;
                });

                $isBlockedByCompanion = $blocks->contains(function (UserBlock $userBlock) use ($authUser, $service): bool {
                    return $userBlock->blocker_id === $service->user_id && $userBlock->blocked_id === $authUser->id;
                });

                if ($isBlockedByMe || $isBlockedByCompanion) {
                    $message = $isBlockedByMe ? 'Невозможно откликнуться на услугу, вы заблокировали пользователя!' : 'Невозможно откликнуться на услугу, пользователь вас заблокировал!';

                    throw new UserBlockedException($message);
                }
            }

            if ($service->user_id === $authUser->id) {
                throw new CannotRespondToOwnServiceException;
            }

            $response = $this->serviceRepository->createServiceResponse($service->id, $authUser->id);

            $chatInput = new CreateChatInput($authUser->id, $service->user_id, $service->id);
            $chat = ($this->createChat)($chatInput);

            if ($response->wasRecentlyCreated) {
                DB::afterCommit(static function () use ($chat, $service) {
                    ServiceResponseJob::dispatch($chat->chatId, $service->id, $service->user_id, $chat->clientId);
                });
            }

            return new ResponseServiceOutput(
                $response->id,
                $response->service_id,
                $chat->clientId,
                $chat->providerId,
                $chat->chatId,
            );
        });
    }
}
