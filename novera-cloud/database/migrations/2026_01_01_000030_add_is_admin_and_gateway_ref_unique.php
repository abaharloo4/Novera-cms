<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_admin')->default(false)->after('email_verified_at');
        });

        Schema::table('cloud_orders', function (Blueprint $table): void {
            $table->unique('gateway_ref');
        });
    }

    public function down(): void
    {
        Schema::table('cloud_orders', function (Blueprint $table): void {
            $table->dropUnique(['gateway_ref']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('is_admin');
        });
    }
};
