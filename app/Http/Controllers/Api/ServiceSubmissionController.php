<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ServiceSubmissionNotFoundException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateServiceSubmissionRequest;
use App\Http\Requests\UpdateServiceSubmissionRequest;
use App\UseCases\ServiceSubmission\Create\CreateServiceSubmission;
use App\UseCases\ServiceSubmission\Create\CreateServiceSubmissionInput;
use App\UseCases\ServiceSubmission\Delete\DeleteServiceSubmission;
use App\UseCases\ServiceSubmission\Delete\DeleteServiceSubmissionInput;
use App\UseCases\ServiceSubmission\DeleteMedia\DeleteMediaServiceSubmission;
use App\UseCases\ServiceSubmission\DeleteMedia\DeleteMediaServiceSubmissionInput;
use App\UseCases\ServiceSubmission\QueryDetail\QueryDetailServiceSubmission;
use App\UseCases\ServiceSubmission\QueryDetail\QueryDetailServiceSubmissionInput;
use App\UseCases\ServiceSubmission\QueryList\QueryListServiceSubmission;
use App\UseCases\ServiceSubmission\Update\UpdateServiceSubmission;
use App\UseCases\ServiceSubmission\Update\UpdateServiceSubmissionInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Random\RandomException;

class ServiceSubmissionController extends Controller
{
    /**
     * @throws \Throwable
     * @throws RandomException
     */
    public function store(CreateServiceSubmissionRequest $request, CreateServiceSubmission $createServiceSubmission): JsonResponse
    {
        $input = new CreateServiceSubmissionInput(
            $request->filled('title') ? $request->string('title')->toString() : null,
            $request->filled('description') ? $request->string('description')->toString() : null,
            $request->filled('price') ? $request->integer('price') : null,
            $request->filled('category_id') ? $request->integer('category_id') : null,
            $request->filled('service_id') ? $request->integer('service_id') : null,
            $request->filled('images') ? $request->imageIds() : null,
        );

        $output = ($createServiceSubmission)($input);

        return response()->json([
            'id' => $output->id,
            'submission_title' => $output->submissionTitle,
            'service_title' => $output->serviceTitle,
            'description' => $output->description,
            'price' => $output->price,
            'created_at' => $output->createdAt,
            'status' => $output->status,
            'service' => $output->service,
            'category' => $output->category,
            'images' => $output->images,
        ]);
    }

    /**
     * @throws ServiceSubmissionNotFoundException
     * @throws \Throwable
     */
    public function update(UpdateServiceSubmissionRequest $request, UpdateServiceSubmission $updateServiceSubmission): JsonResponse
    {
        $input = new UpdateServiceSubmissionInput(
            (int) $request->route('submissionId'),
            $request->filled('title') ? $request->string('title')->toString() : null,
            $request->filled('description') ? $request->string('description')->toString() : null,
            $request->filled('price') ? $request->integer('price') : null,
            $request->filled('category_id') ? $request->integer('category_id') : null,
            $request->filled('images') ? $request->imageIds() : null
        );

        $output = ($updateServiceSubmission)($input);

        return response()->json([
            'id' => $output->id,
            'submission_title' => $output->submissionTitle,
            'service_title' => $output->serviceTitle,
            'description' => $output->description,
            'price' => $output->price,
            'created_at' => $output->createdAt,
            'status' => $output->status,
            'service' => $output->service,
            'category' => $output->category,
            'images' => $output->images,
        ]);
    }

    /**
     * @throws \Throwable
     */
    public function destroy(Request $request, DeleteServiceSubmission $deleteServiceSubmission): Response
    {
        $input = new DeleteServiceSubmissionInput((int) $request->route('submissionId'));

        ($deleteServiceSubmission)($input);

        return response()->noContent();
    }

    /**
     * @throws \Throwable
     */
    public function destroyMedia(Request $request, DeleteMediaServiceSubmission $deleteMediaServiceSubmission): Response
    {
        $input = new DeleteMediaServiceSubmissionInput((int) $request->route('submissionId'), (int) $request->route('mediaId'));

        ($deleteMediaServiceSubmission)($input);

        return response()->noContent();
    }

    public function index(QueryListServiceSubmission $queryListServiceSubmission): JsonResponse
    {
        $output = ($queryListServiceSubmission)();

        return response()->json([
            'data' => $output->items,
        ]);
    }

    /**
     * @throws ServiceSubmissionNotFoundException
     */
    public function show(Request $request, QueryDetailServiceSubmission $queryDetailServiceSubmission): JsonResponse
    {
        $input = new QueryDetailServiceSubmissionInput((int) $request->route('submissionId'));

        $output = ($queryDetailServiceSubmission)($input);

        return response()->json([
            'id' => $output->id,
            'submission_title' => $output->submissionTitle,
            'service_title' => $output->serviceTitle,
            'description' => $output->description,
            'price' => $output->price,
            'created_at' => $output->createdAt,
            'status' => $output->status,
            'rejection_reason' => $output->rejection_reason,
            'service' => $output->service,
            'category' => $output->category,
            'images' => $output->images,
        ]);
    }
}
