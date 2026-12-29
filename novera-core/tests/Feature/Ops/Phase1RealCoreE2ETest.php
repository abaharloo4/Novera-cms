<?php

declare(strict_types=1);

use App\Core\Actions\AuditLogger;
use App\Core\Actions\EmergencyModeService;
use App\Core\Models\Permission;
use App\Core\Models\Role;
use App\ImportExport\Models\ImportJob;
use App\ImportExport\Models\ImportJobError;
use App\Models\User;
use App\PageBuilder\Actions\DocumentService;
use App\PageBuilder\Domain\BlockRegistry;
use App\PageBuilder\Domain\CompilerService;
use App\PageBuilder\Domain\DocumentSchemaValidator;
use App\Reports\Models\DailySalesReport;
use App\Support\Models\SupportTicket;
use App\Support\Models\SupportTicketMessage;
use Illuminate\Support\Facades\Schema;

it('creates portable tables and persists real Eloquent records for tickets, reports, and imports', function (): void {
    expect(Schema::hasTable('support_tickets'))->toBeTrue();
    expect(Schema::hasTable('support_ticket_messages'))->toBeTrue();
    expect(Schema::hasTable('report_daily_sales'))->toBeTrue();
    expect(Schema::hasTable('import_jobs'))->toBeTrue();
    expect(Schema::hasTable('import_job_errors'))->toBeTrue();

    $ticket = SupportTicket::query()->create([
        'ticket_number' => 'TKT-1001',
        'subject' => 'خطا در ثبت سفارش',
        'category' => 'orders',
        'priority' => 'high',
        'status' => 'open',
    ]);
    SupportTicketMessage::query()->create([
        'ticket_id' => $ticket->id,
        'is_internal_note' => false,
        'body' => 'لطفاً بررسی کنید.',
    ]);
    expect($ticket->messages()->count())->toBe(1);

    $report = DailySalesReport::query()->create([
        'report_date_utc' => '2026-12-29',
        'jalali_date' => '1405-10-08',
        'orders_count' => 12,
        'gross_sales' => 5000000,
        'refund_total' => 200000,
        'net_sales' => 4800000,
    ]);
    expect($report->net_sales)->toBe(4800000);

    $job = ImportJob::query()->create([
        'type' => 'products_csv',
        'source_name' => 'products.csv',
        'status' => 'completed',
        'total_rows' => 10,
        'created_count' => 9,
        'updated_count' => 0,
        'error_count' => 1,
    ]);
    ImportJobError::query()->create([
        'import_job_id' => $job->id,
        'row_number' => 4,
        'error_message' => 'SKU missing',
    ]);
    expect($job->errors()->count())->toBe(1);
});

it('blocks API routes with HTTP 503 RFC 7807 JSON when EmergencyMode is active', function (): void {
    $emergency = new EmergencyModeService;
    $emergency->activate('incident-drill', '1');

    $res = $this->getJson('/api/v1/entries')->assertStatus(503);
    expect($res->json('code'))->toBe('emergency_mode');
    expect($res->json('status'))->toBe(503);

    $emergency->deactivate();
});

it('passes lock and private preview URLs inside builderConfig for the React editor', function (): void {
    $perm = Permission::query()->firstOrCreate(['name' => 'builder.edit'], ['module' => 'builder', 'label' => 'Edit Builder']);
    $role = Role::query()->firstOrCreate(['slug' => 'pb_cfg_editor'], ['name' => 'Config Editor']);
    $role->permissions()->syncWithoutDetaching([$perm->id]);
    $user = User::factory()->create();
    $user->roles()->syncWithoutDetaching([$role->id]);

    $service = new DocumentService(new CompilerService(new BlockRegistry, new DocumentSchemaValidator), new AuditLogger);
    $doc = $service->create('تست کانفیگ', 'page', 'fa', 'cfg-test');

    $this->actingAs($user)
        ->get(route('novera.builder.edit', $doc))
        ->assertOk()
        ->assertSee('lockHeartbeatUrl', false)
        ->assertSee('lockTakeOverUrl', false)
        ->assertSee('previewTokenUrl', false);
});
