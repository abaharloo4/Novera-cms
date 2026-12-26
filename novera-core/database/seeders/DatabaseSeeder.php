<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Content\Actions\ContentTypeManager;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(ContentTypeManager $contentTypes): void
    {
        $this->call(RolesSeeder::class);
        $contentTypes->seedBuiltInTypes();
    }
}
