<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_types', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('singular_label', 120);
            $table->string('plural_label', 120);
            $table->string('icon', 80)->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_public')->default(true);
            $table->boolean('has_archive')->default(true);
            $table->text('supports_json')->nullable();
            $table->timestamps();
        });

        Schema::create('taxonomies', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('label', 120);
            $table->boolean('is_hierarchical')->default(false);
            $table->boolean('is_system')->default(false);
            $table->text('post_types_json')->nullable();
            $table->timestamps();
        });

        Schema::create('entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_type_id')->constrained('post_types')->cascadeOnDelete();
            $table->string('status', 32)->default('draft')->index();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable()->index();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('entry_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entry_id')->constrained('entries')->cascadeOnDelete();
            $table->foreignId('post_type_id')->constrained('post_types')->cascadeOnDelete();
            $table->string('locale', 10)->default('fa');
            $table->string('title', 255);
            $table->string('slug', 190);
            $table->text('excerpt')->nullable();
            $table->longText('content_html')->nullable();
            $table->longText('custom_fields_json')->nullable();
            $table->timestamps();

            $table->unique(['entry_id', 'locale']);
            $table->unique(['post_type_id', 'locale', 'slug']);
        });

        Schema::create('entry_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entry_id')->constrained('entries')->cascadeOnDelete();
            $table->string('locale', 10)->default('fa');
            $table->unsignedInteger('version');
            $table->longText('snapshot_json');
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entry_id', 'locale', 'version']);
        });

        Schema::create('terms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('taxonomy_id')->constrained('taxonomies')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('terms')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('term_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $table->foreignId('taxonomy_id')->constrained('taxonomies')->cascadeOnDelete();
            $table->string('locale', 10)->default('fa');
            $table->string('name', 160);
            $table->string('slug', 160);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['term_id', 'locale']);
            $table->unique(['taxonomy_id', 'locale', 'slug']);
        });

        Schema::create('entry_terms', function (Blueprint $table): void {
            $table->foreignId('entry_id')->constrained('entries')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $table->primary(['entry_id', 'term_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entry_terms');
        Schema::dropIfExists('term_translations');
        Schema::dropIfExists('terms');
        Schema::dropIfExists('entry_revisions');
        Schema::dropIfExists('entry_translations');
        Schema::dropIfExists('entries');
        Schema::dropIfExists('taxonomies');
        Schema::dropIfExists('post_types');
    }
};
