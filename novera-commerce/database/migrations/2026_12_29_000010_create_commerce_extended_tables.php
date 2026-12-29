<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commerce_customers', function (Blueprint $table): void {
            $table->id();
            $table->string('phone', 32)->unique();
            $table->string('full_name', 191)->nullable();
            $table->string('email', 191)->nullable()->index();
            $table->string('national_code', 16)->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->longText('meta_json')->nullable();
            $table->timestamps();
        });

        Schema::create('commerce_customer_addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')
                ->constrained('commerce_customers')
                ->cascadeOnDelete();
            $table->string('title', 120)->nullable();
            $table->string('province', 120);
            $table->string('city', 120);
            $table->string('postal_code', 20)->nullable();
            $table->text('address_line');
            $table->string('latitude', 32)->nullable();
            $table->string('longitude', 32)->nullable();
            $table->boolean('is_default')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('commerce_wallets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')
                ->unique()
                ->constrained('commerce_customers')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('balance_rial')->default(0);
            $table->timestamps();
        });

        Schema::create('commerce_wallet_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('wallet_id')
                ->constrained('commerce_wallets')
                ->cascadeOnDelete();
            $table->string('type', 16)->index();
            $table->unsignedBigInteger('amount_rial');
            $table->unsignedBigInteger('balance_after_rial');
            $table->string('reference_key', 128)->unique();
            $table->string('description', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('commerce_invoice_sequences', function (Blueprint $table): void {
            $table->id();
            $table->string('series', 32);
            $table->unsignedSmallInteger('jalali_year');
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['series', 'jalali_year']);
        });

        Schema::create('commerce_shipping_zones', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->longText('provinces_json')->nullable();
            $table->longText('cities_json')->nullable();
            $table->unsignedBigInteger('base_rate_rial')->default(0);
            $table->unsignedBigInteger('free_shipping_threshold_rial')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('commerce_return_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('commerce_orders')
                ->cascadeOnDelete();
            $table->string('status', 32)->default('requested')->index();
            $table->string('reason', 255);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('refund_amount_rial')->default(0);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('commerce_blacklist_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 32)->index();
            $table->string('value', 191)->index();
            $table->string('reason', 255)->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['type', 'value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commerce_blacklist_entries');
        Schema::dropIfExists('commerce_return_requests');
        Schema::dropIfExists('commerce_shipping_zones');
        Schema::dropIfExists('commerce_invoice_sequences');
        Schema::dropIfExists('commerce_wallet_transactions');
        Schema::dropIfExists('commerce_wallets');
        Schema::dropIfExists('commerce_customer_addresses');
        Schema::dropIfExists('commerce_customers');
    }
};
