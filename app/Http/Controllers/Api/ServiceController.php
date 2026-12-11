<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ServiceNotFoundException;
use App\Http\Controllers\Controller;
use App\Http\Requests\QueryListServiceRequest;
use App\UseCases\Service\Delete\DeleteService;
use App\UseCases\Service\Delete\DeleteServiceInput;
use App\UseCases\Service\DeleteMedia\DeleteMediaService;
use App\UseCases\Service\DeleteMedia\DeleteMediaServiceInput;
use App\UseCases\Service\QueryDetail\QueryDetailService;
use App\UseCases\Service\QueryDetail\QueryDetailServiceInput;
use App\UseCases\Service\QueryList\QueryListService;
use App\UseCases\Service\QueryList\QueryListServiceInput;
use App\UseCases\Service\Response\ResponseService;
use App\UseCases\Service\Response\ResponseServiceInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ServiceController extends Controller
{
    public function index(QueryListServiceRequest $request, QueryListService $queryListService): JsonResponse
    {
        $input = new QueryListServiceInput(
            $request->filled('category_id') ? $request->integer('category_id') : null,
            $request->filled('min_price') ? $request->integer('min_price') : null,
            $request->filled('max_price') ? $request->integer('max_price') : null,
            $request->filled('search') ? $request->string('search')->toString() : null,
        );

        $output = ($queryListService)($input);

        return response()->json([
            'data' => $output->services,
            'meta' => [
                'current_page' => $output->currentPage,
                'last_page' => $output->lastPage,
                'per_page' => $output->perPage,
                'total' => $output->total,
                'has_more_pages' => $output->hasMorePages,
            ],
        ]);
    }

    /**
     * @throws ServiceNotFoundException
     */
    public function show(Request $request, QueryDetailService $queryDetailService): JsonResponse
    {
        $input = new QueryDetailServiceInput((int) $request->route('serviceId'));

        $output = ($queryDetailService)($input);

        return response()->json([
            'id' => $output->id,
            'title' => $output->title,
            'description' => $output->description,
            'price' => $output->price,
            'user_id' => $output->user,
            'category' => $output->category,
            'images' => $output->images,
            'is_responded' => $output->isResponded,
            'response_id' => $output->responseId,
        ]);
    }

    /**
     * @throws \Throwable
     */
    public function destroy(Request $request, DeleteService $deleteService): Response
    {
        $input = new DeleteServiceInput((int) $request->route('serviceId'));

        $deleteService($input);

        return response()->noContent();
    }

    /**
     * @throws \Throwable
     */
    public function destroyMedia(Request $request, DeleteMediaService $deleteMediaService): Response
    {
        $input = new DeleteMediaServiceInput((int) $request->route('serviceId'), (int) $request->route('mediaId'));

        ($deleteMediaService)($input);

        return response()->noContent();
    }

    /**
     * @throws \Throwable
     */
    public function respond(Request $request, ResponseService $responseService): JsonResponse
    {
        $input = new ResponseServiceInput((int) $request->route('serviceId'));

        $output = ($responseService)($input);

        return response()->json([
            'id' => $output->id,
            'service_id' => $output->serviceId,
            'client_id' => $output->clientId,
            'provider_id' => $output->providerId,
            'chat_id' => $output->chatId,
        ]);
    }
}
