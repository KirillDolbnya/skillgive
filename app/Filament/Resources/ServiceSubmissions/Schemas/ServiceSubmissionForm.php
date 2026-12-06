<?php

namespace App\Filament\Resources\ServiceSubmissions\Schemas;

use App\Enums\ServiceSubmissionStatus;
use App\Models\ServiceSubmission;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Schemas\Schema;

class ServiceSubmissionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('service_title')
                    ->label('Заголовок')
                    ->disabled(),
                TextInput::make('description')
                    ->label('Описание')
                    ->disabled(),
                TextInput::make('price')
                    ->label('Цена')
                    ->disabled(),
                Select::make('category_id')
                    ->label('Категория')
                    ->relationship('category', 'name')
                    ->disabled(),
                ImageEntry::make('media.file_path')
                    ->label('Изображения')
                    ->disk('public')
                    ->height(150)
                    ->square()
                    ->visible(fn (ServiceSubmission $submission) => $submission->status === ServiceSubmissionStatus::Pending),
            ]);
    }
}
