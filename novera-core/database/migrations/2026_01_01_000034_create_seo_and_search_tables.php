<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_metadata', function (Blueprint $table): void {
            $table->id();
            $table->string('model_type', 120);
            $table->string('model_id', 64);
            $table->string('locale', 10)->default('fa');
            $table->string('meta_title', 255)->nullable();
            $table->text('meta_description')->nullable();
            $table->string('canonical_url', 500)->nullable();
            $table->boolean('noindex')->default(false);
            $table->longText('schema_json')->nullable();
            $table->timestamps();

            $table->unique(['model_type', 'model_id', 'locale']);
        });

        Schema::create('redirects', function (Blueprint $table): void {
            $table->id();
            $table->string('source_path', 500)->unique();
            $table->string('target_path', 500);
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->unsignedBigInteger('hits')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('not_found_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('path', 500)->unique();
            $table->unsignedBigInteger('hits')->default(1);
            $table->timestamp('last_seen_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('search_index', function (Blueprint $table): void {
            $table->id();
            $table->string('document_type', 64)->index();
            $table->string('document_id', 64);
            $table->string('locale', 10)->default('fa')->index();
            $table->string('title', 255);
            $table->string('normalized_title', 255)->index();
            $table->string('normalized_slug', 255)->index();
            $table->longText('normalized_body')->nullable();
            $table->string('url', 500);
            $table->timestamps();

            $table->unique(['document_type', 'document_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_index');
        Schema::dropIfExists('not_found_logs');
        Schema::dropIfExists('redirects');
        Schema::dropIfExists('seo_metadata');
    }
};
