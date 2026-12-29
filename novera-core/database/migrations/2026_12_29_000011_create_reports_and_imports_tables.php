<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_daily_sales', function (Blueprint $table): void {
            $table->id();
            $table->date('report_date_utc')->unique();
            $table->string('jalali_date', 10)->index();
            $table->unsignedInteger('orders_count')->default(0);
            $table->bigInteger('gross_sales')->default(0);
            $table->bigInteger('refund_total')->default(0);
            $table->bigInteger('net_sales')->default(0);
            $table->timestamps();
        });

        Schema::create('import_jobs', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 64)->index();
            $table->string('source_name', 255);
            $table->string('status', 32)->default('pending')->index();
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('error_count')->default(0);
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('import_job_errors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('import_job_id')->constrained('import_jobs')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->text('error_message');
            $table->longText('row_payload')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_job_errors');
        Schema::dropIfExists('import_jobs');
        Schema::dropIfExists('report_daily_sales');
    }
};
