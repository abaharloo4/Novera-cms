<?php

declare(strict_types=1);

namespace App\Filament\Resources\CloudProducts\Pages;

use App\Filament\Resources\CloudProducts\CloudProductResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCloudProducts extends ManageRecords
{
    protected static string $resource = CloudProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
