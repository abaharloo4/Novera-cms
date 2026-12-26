<?php

declare(strict_types=1);

namespace App\Filament\Resources\CloudReleases\Pages;

use App\Cloud\Crypto\AsymmetricSigner;
use App\Cloud\Models\CloudProduct;
use App\Cloud\Models\CloudRelease;
use App\Cloud\Models\CloudSigningKey;
use App\Filament\Resources\CloudReleases\CloudReleaseResource;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ManageCloudReleases extends ManageRecords
{
    protected static string $resource = CloudReleaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('publish_release')
                ->label('انتشار نسخه جدید')
                ->icon(Heroicon::OutlinedCloudArrowUp)
                ->form([
                    Select::make('cloud_product_id')
                        ->label('محصول')
                        ->options(fn (): array => CloudProduct::query()->pluck('name', 'id')->all())
                        ->required(),
                    TextInput::make('version')
                        ->label('شماره نسخه')
                        ->placeholder('1.0.1')
                        ->required(),
                    TextInput::make('min_core_version')
                        ->label('حداقل نسخه هسته')
                        ->default('0.1.0')
                        ->required(),
                    FileUpload::make('artifact')
                        ->label('فایل بسته (.zip)')
                        ->disk('local')
                        ->directory('cloud-releases')
                        ->acceptedFileTypes(['application/zip', 'application/x-zip-compressed'])
                        ->required(),
                    Textarea::make('changelog')
                        ->label('تغییرات نسخه')
                        ->rows(3),
                ])
                ->action(function (array $data): void {
                    $product = CloudProduct::query()->findOrFail((int) $data['cloud_product_id']);
                    $key = CloudSigningKey::query()->where('is_active', true)->first();
                    if ($key === null) {
                        throw new RuntimeException('هیچ کلید امضای فعالی یافت نشد.');
                    }

                    $artifactPath = (string) ($data['artifact'] ?? '');
                    $fullPath = Storage::disk('local')->path($artifactPath);
                    $sha256 = hash_file('sha256', $fullPath) ?: '';

                    $signed = AsymmetricSigner::signPayload(
                        payload: [
                            'product' => $product->slug,
                            'version' => (string) $data['version'],
                            'sha256' => $sha256,
                        ],
                        privateKey: Crypt::decryptString($key->private_key_encrypted),
                        algorithm: $key->algorithm,
                    );

                    CloudRelease::query()->create([
                        'cloud_product_id' => $product->id,
                        'version' => (string) $data['version'],
                        'min_core_version' => (string) $data['min_core_version'],
                        'sha256' => $sha256,
                        'signature_b64' => $signed['signature_b64'],
                        'key_id' => $key->key_id,
                        'artifact_path' => $artifactPath,
                        'changelog' => is_string($data['changelog'] ?? null) ? $data['changelog'] : null,
                        'released_at' => Carbon::now('UTC'),
                    ]);

                    $product->update(['latest_version' => (string) $data['version']]);

                    Notification::make()->title("نسخه {$data['version']} با امضای دیجیتال منتشر شد.")->success()->send();
                }),
        ];
    }
}
