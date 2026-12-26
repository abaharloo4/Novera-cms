<?php

declare(strict_types=1);

namespace App\Filament\Resources\Plugins\Pages;

use App\Core\Actions\RbacManager;
use App\Filament\Resources\Plugins\PluginResource;
use App\Models\User;
use App\Ops\Actions\SudoManager;
use App\Plugins\Actions\PluginManager;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ManagePlugins extends ManageRecords
{
    protected static string $resource = PluginResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload_plugin')
                ->label('نصب افزونه (ZIP)')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->visible(function (): bool {
                    $user = auth()->user();

                    return $user instanceof User && $user->hasRole(RbacManager::SUPER_ADMIN_SLUG);
                })
                ->form([
                    FileUpload::make('zip_file')
                        ->label('فایل بسته افزونه (.zip)')
                        ->disk('local')
                        ->directory('tmp-plugins')
                        ->acceptedFileTypes(['application/zip', 'application/x-zip-compressed'])
                        ->maxSize(20480)
                        ->required(),
                    TextInput::make('current_password')
                        ->label('تأیید رمز عبور مدیر کل (Sudo)')
                        ->password()
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $user = auth()->user();
                    if (! $user instanceof User || ! $user->hasRole(RbacManager::SUPER_ADMIN_SLUG)) {
                        Notification::make()->title('فقط مدیر کل مجاز به نصب افزونه است.')->danger()->send();

                        return;
                    }

                    $password = (string) ($data['current_password'] ?? '');
                    if (! Hash::check($password, (string) $user->password)) {
                        Notification::make()->title('رمز عبور تأیید نادرست است.')->danger()->send();

                        return;
                    }

                    app(SudoManager::class)->confirm((string) $user->id);

                    $relativePath = (string) ($data['zip_file'] ?? '');
                    $fullPath = Storage::disk('local')->path($relativePath);

                    try {
                        $plugin = app(PluginManager::class)->installFromZip($fullPath);
                        Notification::make()
                            ->title("افزونه «{$plugin->name}» نصب شد.")
                            ->success()
                            ->send();
                    } catch (RuntimeException $e) {
                        Notification::make()
                            ->title($e->getMessage())
                            ->danger()
                            ->send();
                    } finally {
                        if ($relativePath !== '') {
                            Storage::disk('local')->delete($relativePath);
                        }
                    }
                }),
        ];
    }
}
