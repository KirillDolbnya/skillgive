<?php

namespace App\UseCases\Service\DeleteMedia;

readonly class DeleteMediaServiceInput
{
    public function __construct(
        public int $serviceId,
        public int $mediaId,
    ) {}
}
