<?php

declare(strict_types=1);

namespace App\Filament\Resources\CloudSigningKeys\Pages;

use App\Cloud\Actions\LicenseIssuer;
use App\Filament\Resources\CloudSigningKeys\CloudSigningKeyResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageCloudSigningKeys extends ManageRecords
{
    protected static string $resource = CloudSigningKeyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('rotate_key')
                ->label('چرخش کلید امضا (Rotate)')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('warning')
                ->requiresConfirmation()
                ->action(function (): void {
                    $key = app(LicenseIssuer::class)->rotateSigningKey();
                    Notification::make()->title("کلید جدید {$key->key_id} فعال شد.")->success()->send();
                }),
        ];
    }
}
