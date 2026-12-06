<?php

namespace App\UseCases\Service\Response;

use App\Exceptions\CannotRespondToOwnServiceException;
use App\Exceptions\ServiceNotFoundException;
use App\Repositories\ServiceRepository;
use App\Telegram\Notifications\RespondedService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ResponseService
{
    public function __construct(
        private readonly ServiceRepository $serviceRepository,
        private readonly RespondedService $responseService
    ) {}

    /**
     * @throws \Throwable
     */
    public function __invoke(ResponseServiceInput $input): ResponseServiceOutput
    {
        $service = null;
        $response = null;
        $user = null;

        $output = DB::transaction(function () use ($input, &$service, &$response, &$user) {
            $authUser = auth('api')->user();

            $service = $this->serviceRepository->getByIdForUpdate($input->serviceId);

            if ($service === null) {
                throw new ServiceNotFoundException;
            }

            if ($service->user_id === $authUser->id) {
                throw new CannotRespondToOwnServiceException;
            }

            $user = $service->user;
            $response = $this->serviceRepository->createServiceResponse($service->id, $authUser->id);

            return new ResponseServiceOutput(
                $response->id,
                $response->service_id,
            );
        });

        if ($response->wasRecentlyCreated) {
            DB::afterCommit(function () use ($service, $user) {
                try {
                    $this->responseService->handle($service->title, $user->telegram_id);
                } catch (\Throwable $e) {
                    Log::error('Failed to send Telegram notification about service response', ['exception' => $e]);
                }
            });
        }

        return $output;
    }
}
