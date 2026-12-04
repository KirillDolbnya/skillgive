<?php

namespace App\Enums;

enum ServiceSubmissionType: string
{
    case Create = 'create';
    case Update = 'update';

    public function getLabel(): string
    {
        return match ($this) {
            self::Create => 'Создание',
            self::Update => 'Удаление'
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Create => 'success',
            self::Update => 'info'
        };
    }
}
