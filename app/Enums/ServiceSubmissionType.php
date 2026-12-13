<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ServiceSubmissionType: string implements HasColor, HasLabel
{
    case Create = 'create';
    case Update = 'update';

    public function getLabel(): string
    {
        return match ($this) {
            self::Create => 'Создание',
            self::Update => 'Обновление'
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
