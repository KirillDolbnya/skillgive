<?php

namespace App\Filament\Resources\ServiceSubmissions\Pages;

use App\Filament\Resources\ServiceSubmissions\ServiceSubmissionResource;
use Filament\Resources\Pages\ListRecords;

class ListServiceSubmissions extends ListRecords
{
    protected static string $resource = ServiceSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
