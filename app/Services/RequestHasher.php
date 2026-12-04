<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

class RequestHasher
{
    /**
     * @param  array<string, mixed>  $body
     * @param  array<string, mixed>  $files
     */
    public function hash(array $body, ?array $files): string
    {
        $this->sortRecursive($body);

        $files = $files ?? [];
        $filesHash = $this->hashFiles($files);
        $this->sortRecursive($filesHash);

        $request = implode('|', [
            json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            json_encode($filesHash),
        ]);

        return hash('sha256', $request);
    }

    /**
     * @param  array<mixed>  $files
     * @return array<mixed>
     */
    private function hashFiles(array $files): array
    {
        $result = [];

        foreach ($files as $key => $file) {
            if (is_array($file)) {
                $result[$key] = $this->hashFiles($file);
            } elseif ($file instanceof UploadedFile && $file->isValid()) {
                $result[$key] = hash_file('sha256', $file->getRealPath());
            }
        }

        return $result;
    }

    /**
     * @param  array<mixed>  $data
     */
    private function sortRecursive(array &$data): void
    {
        if (! array_is_list($data)) {
            ksort($data);
        }

        foreach ($data as &$value) {
            if (is_array($value)) {
                $this->sortRecursive($value);
            }
        }
    }
}
