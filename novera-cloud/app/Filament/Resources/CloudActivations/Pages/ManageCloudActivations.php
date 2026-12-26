<?php

declare(strict_types=1);

namespace App\Filament\Resources\CloudActivations\Pages;

use App\Filament\Resources\CloudActivations\CloudActivationResource;
use Filament\Resources\Pages\ManageRecords;

class ManageCloudActivations extends ManageRecords
{
    protected static string $resource = CloudActivationResource::class;
}
