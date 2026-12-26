<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cloud_products', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 160);
            $table->string('latest_version', 32)->default('1.0.0');
            $table->string('min_core_version', 32)->default('0.1.0');
            $table->timestamps();
        });

        Schema::create('cloud_licenses', function (Blueprint $table): void {
            $table->id();
            $table->string('license_key_hash', 64)->unique();
            $table->string('license_key_prefix', 16);
            $table->string('customer_email', 190)->index();
            $table->text('entitlements_json');
            $table->unsignedInteger('seat_limit')->default(1);
            $table->string('status', 32)->default('active')->index();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('cloud_activations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cloud_license_id')->constrained('cloud_licenses')->cascadeOnDelete();
            $table->string('domain', 255);
            $table->boolean('is_staging')->default(false);
            $table->string('status', 32)->default('active')->index();
            $table->timestamp('last_seen_at')->useCurrent();
            $table->timestamps();

            $table->unique(['cloud_license_id', 'domain']);
        });

        Schema::create('cloud_releases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cloud_product_id')->constrained('cloud_products')->cascadeOnDelete();
            $table->string('version', 32);
            $table->string('min_core_version', 32)->default('0.1.0');
            $table->string('sha256', 64);
            $table->text('signature_b64');
            $table->string('key_id', 64);
            $table->string('artifact_path', 500);
            $table->text('changelog')->nullable();
            $table->timestamp('released_at')->useCurrent();
            $table->timestamps();

            $table->unique(['cloud_product_id', 'version']);
        });

        Schema::create('cloud_signing_keys', function (Blueprint $table): void {
            $table->id();
            $table->string('key_id', 64)->unique();
            $table->string('algorithm', 32)->default('ecdsa-p256-sha256');
            $table->text('public_key_pem');
            $table->longText('private_key_encrypted');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cloud_signing_keys');
        Schema::dropIfExists('cloud_releases');
        Schema::dropIfExists('cloud_activations');
        Schema::dropIfExists('cloud_licenses');
        Schema::dropIfExists('cloud_products');
    }
};
