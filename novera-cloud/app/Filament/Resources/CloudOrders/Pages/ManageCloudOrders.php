<?php

declare(strict_types=1);

namespace App\Filament\Resources\CloudOrders\Pages;

use App\Filament\Resources\CloudOrders\CloudOrderResource;
use Filament\Resources\Pages\ManageRecords;

class ManageCloudOrders extends ManageRecords
{
    protected static string $resource = CloudOrderResource::class;
}
