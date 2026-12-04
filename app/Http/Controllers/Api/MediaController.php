<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImageUploadRequest;
use App\UseCases\Media\ImageUpload\ImageUpload;
use App\UseCases\Media\ImageUpload\ImageUploadInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;

class MediaController extends Controller
{
    /**
     * @throws \Throwable
     */
    public function store(ImageUploadRequest $request, ImageUpload $imageUpload): JsonResponse
    {
        /** @var list<UploadedFile> $images */
        $images = $request->file('images', []);

        $input = new ImageUploadInput($images);

        $output = ($imageUpload)($input);

        return response()->json([
            'data' => $output,
        ]);
    }
}
