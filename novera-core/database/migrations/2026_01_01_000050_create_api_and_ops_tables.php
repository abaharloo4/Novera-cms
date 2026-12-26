<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_endpoints', function (Blueprint $table): void {
            $table->id();
            $table->string('url', 500);
            $table->text('events_json');
            $table->text('secret_encrypted');
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->timestamps();
        });

        Schema::create('webhook_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('webhook_endpoint_id')->constrained('webhook_endpoints')->cascadeOnDelete();
            $table->string('delivery_id', 64)->unique();
            $table->string('event_name', 120)->index();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('status', 32)->default('pending')->index();
            $table->text('error_message')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('installation_state', function (Blueprint $table): void {
            $table->id();
            $table->string('version', 32);
            $table->boolean('is_locked')->default(false);
            $table->timestamp('installed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('scheduler_heartbeats', function (Blueprint $table): void {
            $table->id();
            $table->string('task_name', 100)->unique();
            $table->timestamp('last_run_at');
            $table->string('status', 32)->default('ok');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduler_heartbeats');
        Schema::dropIfExists('installation_state');
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('webhook_endpoints');
    }
};
