<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('builder_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 190);
            $table->string('type', 32)->default('section')->index();
            $table->string('locale', 10)->default('fa')->index();
            $table->unsignedInteger('schema_version')->default(2);
            $table->longText('json_payload');
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['type', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('builder_templates');
    }
};
