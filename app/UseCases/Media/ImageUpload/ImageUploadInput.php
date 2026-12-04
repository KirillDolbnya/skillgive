<?php

namespace App\UseCases\Media\ImageUpload;

use Illuminate\Http\UploadedFile;

readonly class ImageUploadInput
{
    /**
     * @param  list<UploadedFile>  $images
     */
    public function __construct(
        public array $images
    ) {}
}
