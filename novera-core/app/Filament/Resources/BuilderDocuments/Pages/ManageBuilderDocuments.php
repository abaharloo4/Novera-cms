<?php

namespace App\Filament\Resources\BuilderDocuments\Pages;

use App\Filament\Resources\BuilderDocuments\BuilderDocumentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBuilderDocuments extends ManageRecords
{
    protected static string $resource = BuilderDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
