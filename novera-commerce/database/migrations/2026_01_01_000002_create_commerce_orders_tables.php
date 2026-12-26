<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commerce_carts', function (Blueprint $table): void {
            $table->id();
            $table->string('session_id', 128)->nullable()->index();
            $table->unsignedBigInteger('customer_id')->nullable()->index();
            $table->string('status', 32)->default('active')->index();
            $table->string('currency', 8)->default('IRR');
            $table->string('coupon_code', 64)->nullable();
            $table->longText('meta_json')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('commerce_cart_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cart_id')
                ->constrained('commerce_carts')
                ->cascadeOnDelete();
            $table->foreignId('product_id')
                ->constrained('commerce_products')
                ->cascadeOnDelete();
            $table->foreignId('variant_id')
                ->nullable()
                ->constrained('commerce_product_variants')
                ->nullOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('unit_price_rial');
            $table->timestamps();

            $table->unique(['cart_id', 'product_id', 'variant_id']);
        });

        Schema::create('commerce_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number', 64)->unique();
            $table->unsignedBigInteger('customer_id')->nullable()->index();
            $table->string('customer_name', 191)->nullable();
            $table->string('customer_phone', 32)->nullable()->index();
            $table->string('customer_email', 191)->nullable();
            $table->string('order_status', 32)->default('pending_payment')->index();
            $table->string('payment_status', 32)->default('unpaid')->index();
            $table->string('fulfillment_status', 32)->default('unfulfilled')->index();
            $table->string('gateway_ref', 128)->nullable()->index();
            $table->unsignedBigInteger('subtotal_rial')->default(0);
            $table->unsignedBigInteger('discount_rial')->default(0);
            $table->unsignedBigInteger('tax_rial')->default(0);
            $table->unsignedBigInteger('shipping_rial')->default(0);
            $table->unsignedBigInteger('total_rial')->default(0);
            $table->string('shipping_method', 64)->nullable();
            $table->longText('shipping_address_json')->nullable();
            $table->string('coupon_code', 64)->nullable();
            $table->text('notes')->nullable();
            $table->longText('meta_json')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('commerce_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('commerce_orders')
                ->cascadeOnDelete();
            $table->foreignId('product_id')
                ->nullable()
                ->constrained('commerce_products')
                ->nullOnDelete();
            $table->foreignId('variant_id')
                ->nullable()
                ->constrained('commerce_product_variants')
                ->nullOnDelete();
            $table->string('sku', 120)->nullable();
            $table->string('title', 255);
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price_rial');
            $table->unsignedBigInteger('discount_rial')->default(0);
            $table->unsignedBigInteger('tax_rial')->default(0);
            $table->unsignedBigInteger('total_rial');
            $table->longText('meta_json')->nullable();
            $table->timestamps();
        });

        Schema::create('commerce_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('commerce_orders')
                ->cascadeOnDelete();
            $table->string('gateway', 64)->index();
            $table->string('gateway_ref', 128)->nullable()->index();
            $table->string('authority', 128)->nullable()->index();
            $table->string('tracking_code', 128)->nullable();
            $table->string('status', 32)->default('pending')->index();
            $table->unsignedBigInteger('amount_rial');
            $table->string('receipt_path', 255)->nullable();
            $table->string('idempotency_key', 128)->nullable()->unique();
            $table->longText('meta_json')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('commerce_stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')
                ->nullable()
                ->constrained('commerce_products')
                ->nullOnDelete();
            $table->foreignId('variant_id')
                ->nullable()
                ->constrained('commerce_product_variants')
                ->nullOnDelete();
            $table->string('sku', 120)->index();
            $table->string('type', 32)->index();
            $table->integer('quantity');
            $table->string('reference_type', 64)->nullable();
            $table->string('reference_id', 128)->nullable();
            $table->string('reason', 255)->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commerce_stock_movements');
        Schema::dropIfExists('commerce_payments');
        Schema::dropIfExists('commerce_order_items');
        Schema::dropIfExists('commerce_orders');
        Schema::dropIfExists('commerce_cart_items');
        Schema::dropIfExists('commerce_carts');
    }
};
