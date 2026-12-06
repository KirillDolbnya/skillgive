<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\UseCases\Category\QueryList\QueryListCategory;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function index(QueryListCategory $queryListCategory): JsonResponse
    {
        $output = ($queryListCategory)();

        return response()->json([
            'data' => $output->categories,
        ]);
    }
}
