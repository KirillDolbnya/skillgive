<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ServiceSubmissionStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Denied = 'denied';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'На модерации',
            self::Approved => 'Одобрено',
            self::Denied => 'Отклонено',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Denied => 'danger',
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Pending => in_array($next, [self::Approved, self::Denied], true),
            self::Approved, self::Denied => false,
        };
    }
}
