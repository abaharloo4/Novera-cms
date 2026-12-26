<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cloud\Actions\LicenseIssuer;
use App\Cloud\Models\CloudProduct;
use App\Cloud\Models\CloudSigningKey;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        CloudProduct::query()->where('slug', 'core-free')->delete();

        CloudProduct::query()->updateOrCreate(
            ['slug' => 'builder-pro'],
            [
                'name' => 'صفحه‌ساز حرفه‌ای نوورا (Pro)',
                'latest_version' => '1.0.0',
                'min_core_version' => '0.1.0',
            ],
        );

        CloudProduct::query()->updateOrCreate(
            ['slug' => 'commerce'],
            [
                'name' => 'فروشگاه‌ساز نوورا (Commerce)',
                'latest_version' => '1.0.0',
                'min_core_version' => '0.1.0',
            ],
        );

        if (! CloudSigningKey::query()->where('is_active', true)->exists()) {
            app(LicenseIssuer::class)->rotateSigningKey();
        }
    }
}
