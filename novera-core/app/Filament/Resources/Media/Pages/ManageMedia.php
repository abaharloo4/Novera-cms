<?php

declare(strict_types=1);

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\MediaResource;
use App\Media\Actions\MediaManager;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ManageMedia extends ManageRecords
{
    protected static string $resource = MediaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload')
                ->label('آپلود فایل جدید')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->form([
                    FileUpload::make('file')
                        ->label('فایل')
                        ->disk('local')
                        ->directory('tmp-media')
                        ->required(),
                    TextInput::make('alt_text')
                        ->label('متن جایگزین (Alt)'),
                ])
                ->action(function (array $data): void {
                    $relativePath = (string) ($data['file'] ?? '');
                    $disk = Storage::disk('local');

                    try {
                        $content = $disk->get($relativePath);
                        if ($content === null) {
                            throw new RuntimeException('فایل موقت یافت نشد.');
                        }

                        $fullPath = $disk->path($relativePath);
                        $mime = mime_content_type($fullPath) ?: 'application/octet-stream';

                        app(MediaManager::class)->storeRaw(
                            originalName: basename($relativePath),
                            detectedMime: $mime,
                            rawContent: $content,
                            altText: is_string($data['alt_text'] ?? null) ? $data['alt_text'] : null,
                            uploadedBy: auth()->id() ? (int) auth()->id() : null,
                        );

                        Notification::make()->title('فایل با موفقیت آپلود شد.')->success()->send();
                    } catch (RuntimeException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    } finally {
                        if ($relativePath !== '') {
                            $disk->delete($relativePath);
                        }
                    }
                }),
        ];
    }
}
