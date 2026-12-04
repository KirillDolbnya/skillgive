<?php

namespace App\Filament\Resources\ServiceSubmissions;

use App\Filament\Resources\ServiceSubmissions\Pages\EditServiceSubmission;
use App\Filament\Resources\ServiceSubmissions\Pages\ListServiceSubmissions;
use App\Filament\Resources\ServiceSubmissions\Schemas\ServiceSubmissionForm;
use App\Filament\Resources\ServiceSubmissions\Tables\ServiceSubmissionsTable;
use App\Models\ServiceSubmission;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ServiceSubmissionResource extends Resource
{
    protected static ?string $model = ServiceSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $recordTitleAttribute = 'submission_title';

    protected static ?string $navigationLabel = 'Заявки';

    protected static ?string $pluralModelLabel = 'Заявки';

    public static function form(Schema $schema): Schema
    {
        return ServiceSubmissionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ServiceSubmissionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServiceSubmissions::route('/'),
            'edit' => EditServiceSubmission::route('/{record}/edit'),
        ];
    }
}
