<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\QueryListServiceRequest;
use App\UseCases\Service\QueryDetail\QueryDetailService;
use App\UseCases\Service\QueryDetail\QueryDetailServiceInput;
use App\UseCases\Service\QueryList\QueryListService;
use App\UseCases\Service\QueryList\QueryListServiceInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

    public function show(Request $request, QueryDetailService $queryDetailService): JsonResponse
    {
        $input = new QueryDetailServiceInput((int) $request->route('serviceId'));

        $output = ($queryDetailService)($input);

        return response()->json([
            'id' => $output->id,
            'title' => $output->title,
            'description' => $output->description,
            'price' => $output->price,
            'category' => $output->category,
            'images' => $output->images,
        ]);
    }
}
