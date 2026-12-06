<?php

namespace App\UseCases\Media\ImageUpload;

use App\Repositories\MediaRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ImageUpload
{
    public function __construct(
        private readonly MediaRepository $mediaRepository
    ) {}

    /**
     * @throws \Throwable
     */
    public function __invoke(ImageUploadInput $input): ImageUploadOutput
    {
        $user = auth('api')->user();

        $storedPaths = [];

        try {
            return DB::transaction(function () use ($input, &$user, &$storedPaths): ImageUploadOutput {
                $mediaUpload = [];

                foreach ($input->images as $index => $file) {
                    $directory = 'media/'.now()->format('Y/m');
                    $path = $file->store($directory, 'public');

                    if ($path === false) {
                        throw new \RuntimeException('Не удалось сохранить файл на диск.');
                    }

                    $storedPaths[] = $path;

                    $image = $this->mediaRepository->create($path, $user->id, $index);

                    $mediaUpload[] = [
                        'id' => $image->id,
                        'url' => Storage::disk('public')->url($image->file_path),
                    ];
                }

                return new ImageUploadOutput($mediaUpload);
            });
        } catch (\Throwable $e) {

            if ($storedPaths !== []) {
                Storage::disk('public')->delete($storedPaths);
            }

            throw $e;
        }
    }
}
