<?php

namespace App\Dto\BotSettings;

readonly class StartMessageDto
{
    public function __construct(
        public ?string $key = null,
        public ?string $text = null,
        public ?string $file = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['key'] ?? null,
            $data['text'] ?? null,
            $data['file'] ?? null,
        );
    }

    /**
     * @return array{key: ?string, text: ?string, file: ?string}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'text' => $this->text,
            'file' => $this->file,
        ];
    }
}
