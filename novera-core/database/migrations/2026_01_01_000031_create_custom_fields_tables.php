<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('field_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('title', 160);
            $table->text('target_post_types_json')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('field_definitions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('field_group_id')->constrained('field_groups')->cascadeOnDelete();
            $table->string('key', 64);
            $table->string('label', 160);
            $table->string('type', 32);
            $table->boolean('is_required')->default(false);
            $table->boolean('is_filterable')->default(false);
            $table->text('options_json')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['field_group_id', 'key']);
        });

        Schema::create('entry_meta_index', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entry_id')->constrained('entries')->cascadeOnDelete();
            $table->string('locale', 10)->default('fa');
            $table->string('field_key', 64)->index();
            $table->string('value_string', 255)->nullable()->index();
            $table->decimal('value_number', 18, 4)->nullable()->index();

            $table->index(['locale', 'field_key', 'value_string']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entry_meta_index');
        Schema::dropIfExists('field_definitions');
        Schema::dropIfExists('field_groups');
    }
};
