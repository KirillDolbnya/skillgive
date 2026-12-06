<?php

namespace App\UseCases\Media\ImageUpload;

readonly class ImageUploadOutput
{
    /**
     * @param  list<array{id: int, url: string}>  $images
     */
    public function __construct(
        public array $images
    ) {}
}
