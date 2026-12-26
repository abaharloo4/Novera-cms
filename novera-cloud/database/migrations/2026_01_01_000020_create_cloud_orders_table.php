<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cloud_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number', 32)->unique();
            $table->string('plan_slug', 64)->index();
            $table->string('customer_name', 120);
            $table->string('customer_email', 190)->index();
            $table->unsignedBigInteger('amount_toman');
            $table->string('gateway', 32)->default('sandbox');
            $table->string('status', 32)->default('pending')->index();
            $table->string('gateway_ref', 120)->nullable();
            $table->foreignId('cloud_license_id')->nullable()->constrained('cloud_licenses')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cloud_orders');
    }
};
