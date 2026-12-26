<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cloud_orders', function (Blueprint $table): void {
            $table->string('domain')->nullable()->after('customer_email');
        });
    }

    public function down(): void
    {
        Schema::table('cloud_orders', function (Blueprint $table): void {
            $table->dropColumn('domain');
        });
    }
};
