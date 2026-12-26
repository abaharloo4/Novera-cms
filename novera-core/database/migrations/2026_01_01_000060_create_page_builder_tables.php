<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('builder_documents', function (Blueprint $table): void {
            $table->id();
            $table->string('documentable_type', 120)->nullable();
            $table->string('documentable_id', 64)->nullable();
            $table->string('doc_type', 32)->default('page')->index();
            $table->string('locale', 10)->default('fa')->index();
            $table->string('title', 255);
            $table->string('slug', 190)->nullable();
            $table->unsignedInteger('schema_version')->default(1);
            $table->unsignedBigInteger('active_revision_id')->nullable();
            $table->unsignedBigInteger('published_revision_id')->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->timestamps();

            $table->index(['documentable_type', 'documentable_id', 'locale'], 'builder_doc_morph_locale_idx');
        });

        Schema::create('builder_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained('builder_documents')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->longText('json_payload');
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('label', 160)->nullable();
            $table->boolean('is_autosave')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['document_id', 'version']);
        });

        Schema::create('builder_compiled', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained('builder_documents')->cascadeOnDelete();
            $table->string('locale', 10)->default('fa');
            $table->longText('compiled_html');
            $table->longText('compiled_css');
            $table->longText('dynamic_slots_json')->nullable();
            $table->string('content_hash', 64);
            $table->timestamp('compiled_at')->useCurrent();
            $table->timestamps();

            $table->unique(['document_id', 'locale']);
        });

        Schema::create('builder_components', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120);
            $table->string('title', 160);
            $table->string('locale', 10)->default('fa');
            $table->longText('json_payload');
            $table->unsignedInteger('usage_count')->default(0);
            $table->timestamps();

            $table->unique(['slug', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('builder_components');
        Schema::dropIfExists('builder_compiled');
        Schema::dropIfExists('builder_revisions');
        Schema::dropIfExists('builder_documents');
    }
};
