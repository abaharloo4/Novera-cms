<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commerce_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('commerce_categories')
                ->nullOnDelete();
            $table->string('name', 191);
            $table->string('slug', 191)->unique();
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('commerce_products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')
                ->nullable()
                ->constrained('commerce_categories')
                ->nullOnDelete();
            $table->string('name', 255);
            $table->string('slug', 191)->unique();
            $table->string('sku', 120)->nullable()->unique();
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->unsignedBigInteger('price_rial')->default(0);
            $table->unsignedBigInteger('compare_at_price_rial')->nullable();
            $table->string('tax_rate', 16)->default('0.09');
            $table->longText('media_json')->nullable();
            $table->longText('meta_json')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('commerce_product_variants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')
                ->constrained('commerce_products')
                ->cascadeOnDelete();
            $table->string('sku', 120)->unique();
            $table->string('title', 191);
            $table->unsignedBigInteger('price_rial');
            $table->unsignedBigInteger('compare_at_price_rial')->nullable();
            $table->integer('stock_quantity')->default(0);
            $table->unsignedInteger('reserved_quantity')->default(0);
            $table->longText('attributes_json')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commerce_product_variants');
        Schema::dropIfExists('commerce_products');
        Schema::dropIfExists('commerce_categories');
    }
};
