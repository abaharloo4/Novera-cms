<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('themes', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 160);
            $table->string('version', 32);
            $table->string('parent_slug', 80)->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->longText('manifest_json')->nullable();
            $table->timestamps();
        });

        Schema::create('theme_tokens', function (Blueprint $table): void {
            $table->id();
            $table->string('theme_slug', 80);
            $table->string('mode', 16)->default('light');
            $table->longText('tokens_json');
            $table->timestamps();

            $table->unique(['theme_slug', 'mode']);
        });

        Schema::create('plugins', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('name', 160);
            $table->string('version', 32);
            $table->string('status', 32)->default('installed')->index();
            $table->boolean('is_signed')->default(false);
            $table->boolean('requires_ioncube')->default(false);
            $table->longText('manifest_json');
            $table->unsignedInteger('error_count')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::create('license_tokens_cache', function (Blueprint $table): void {
            $table->id();
            $table->string('product_id', 100)->unique();
            $table->string('domain', 255);
            $table->longText('raw_payload_json');
            $table->text('signature_b64');
            $table->string('key_id', 64);
            $table->timestamp('fetched_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('grace_until')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_tokens_cache');
        Schema::dropIfExists('plugins');
        Schema::dropIfExists('theme_tokens');
        Schema::dropIfExists('themes');
    }
};
