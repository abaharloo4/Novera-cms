<?php

declare(strict_types=1);

namespace App\Filament\Resources\Themes\Pages;

use App\Core\Actions\RbacManager;
use App\Filament\Resources\Themes\ThemeResource;
use App\Models\User;
use App\Ops\Actions\SudoManager;
use App\Themes\Actions\ThemeManager;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ManageThemes extends ManageRecords
{
    protected static string $resource = ThemeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload_theme')
                ->label('نصب قالب (ZIP)')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->visible(function (): bool {
                    $user = auth()->user();

                    return $user instanceof User && $user->hasRole(RbacManager::SUPER_ADMIN_SLUG);
                })
                ->form([
                    FileUpload::make('zip_file')
                        ->label('فایل بسته قالب (.zip)')
                        ->disk('local')
                        ->directory('tmp-themes')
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
                        Notification::make()->title('فقط مدیر کل مجاز به نصب قالب است.')->danger()->send();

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
                        $theme = app(ThemeManager::class)->installFromZip($fullPath);
                        Notification::make()
                            ->title("قالب «{$theme->name}» نصب شد.")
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
