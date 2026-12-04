<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateServiceSubmissionRequest;
use App\UseCases\ServiceSubmission\Create\CreateServiceSubmission;
use App\UseCases\ServiceSubmission\Create\CreateServiceSubmissionInput;
use Illuminate\Http\JsonResponse;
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
            'submission_title' => $output->submissionTitle,
            'service_title' => $output->serviceTitle,
            'description' => $output->description,
            'price' => $output->price,
            'category' => $output->category,
            'images' => $output->images,
        ]);
    }
}
