<?php

declare(strict_types=1);

use App\Cloud\Actions\LicenseIssuer;
use App\Cloud\Models\CloudActivation;
use App\Cloud\Models\CloudLicense;
use App\Cloud\Models\CloudOrder;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

it('rejects guest checkout for an existing email and redirects to portal login (T01-01)', function (): void {
    User::factory()->create([
        'email' => 'existing@example.ir',
        'password' => Hash::make('RealPassword123'),
        'is_admin' => false,
    ]);

    $response = $this->post(route('checkout.store', 'builder-pro-single'), [
        'customer_name' => 'Attacker',
        'customer_email' => 'existing@example.ir',
        'domain' => 'attacker.ir',
        'password' => 'RealPassword123',
        'gateway' => 'sandbox',
    ]);

    $response->assertRedirect(route('portal.login', ['redirect_to' => route('checkout.show', 'builder-pro-single', false)]));
    $response->assertSessionHasErrors('customer_email');
    $this->assertGuest();
});

it('prevents mass assignment of is_admin and blocks @novera.ir signup from /admin (T01-02)', function (): void {
    $user = User::query()->create([
        'name' => 'Fake Admin',
        'email' => 'intruder@novera.ir',
        'password' => 'Secret1234',
        'email_verified_at' => now(),
        'is_admin' => true,
    ]);

    expect($user->fresh()?->is_admin)->toBeFalse();
    $this->actingAs($user->fresh())->get('/admin')->assertForbidden();
});

it('creates an admin via cloud:make-admin artisan command (T01-02)', function (): void {
    $this->artisan('cloud:make-admin', [
        'email' => 'ops@novera.ir',
        '--name' => 'Ops Admin',
        '--password' => 'StrongPass#2026',
    ])->assertSuccessful();

    $admin = User::query()->where('email', 'ops@novera.ir')->firstOrFail();
    expect($admin->is_admin)->toBeTrue();
    expect($admin->email_verified_at)->not->toBeNull();
    expect(Hash::check('StrongPass#2026', (string) $admin->password))->toBeTrue();
});

it('issues exactly one license on duplicate verified callbacks and zero on forged callbacks (T01-03)', function (): void {
    app(LicenseIssuer::class)->rotateSigningKey();
    config()->set('services.zarinpal.merchant_id', '00000000-0000-0000-0000-000000000000');

    $owner = User::factory()->create(['email' => 'buyer@example.ir', 'is_admin' => false]);
    $order = CloudOrder::query()->create([
        'order_number' => 'NV-VERIFY01',
        'plan_slug' => 'builder-pro-single',
        'customer_name' => 'Buyer',
        'customer_email' => 'buyer@example.ir',
        'domain' => 'verified.ir',
        'amount_toman' => 1_990_000,
        'gateway' => 'zarinpal',
        'gateway_ref' => 'A00000000000000000000000000000099',
        'status' => 'pending',
    ]);

    Http::fake([
        'https://payment.zarinpal.com/pg/v4/payment/verify.json' => Http::sequence()
            ->push(['data' => ['code' => -51]], 200)
            ->push(['data' => ['code' => 100]], 200)
            ->push(['data' => ['code' => 101]], 200),
    ]);

    // Failed server-side verify -> no license
    $this->actingAs($owner)
        ->get('/checkout/callback/NV-VERIFY01?Status=OK&Authority=A00000000000000000000000000000099')
        ->assertOk();
    expect($order->fresh()?->status)->toBe('pending');
    expect(CloudLicense::query()->count())->toBe(0);

    // First valid verify -> 1 license
    $this->actingAs($owner)
        ->get('/checkout/callback/NV-VERIFY01?Status=OK&Authority=A00000000000000000000000000000099')
        ->assertOk();
    expect($order->fresh()?->status)->toBe('paid');
    expect(CloudLicense::query()->count())->toBe(1);

    // Duplicate callback -> still 1 license
    $this->actingAs($owner)
        ->get('/checkout/callback/NV-VERIFY01?Status=OK&Authority=A00000000000000000000000000000099')
        ->assertOk();
    expect(CloudLicense::query()->count())->toBe(1);
});

it('forbids viewing another customers order receipt (T01-04)', function (): void {
    $owner = User::factory()->create(['email' => 'owner@example.ir', 'is_admin' => false]);
    $other = User::factory()->create(['email' => 'other@example.ir', 'is_admin' => false]);

    CloudOrder::query()->create([
        'order_number' => 'NV-PRIV001',
        'plan_slug' => 'builder-pro-single',
        'customer_name' => 'Owner',
        'customer_email' => 'owner@example.ir',
        'domain' => 'owner.ir',
        'amount_toman' => 1_990_000,
        'gateway' => 'zarinpal',
        'gateway_ref' => 'A00000000000000000000000000000077',
        'status' => 'paid',
    ]);

    $this->get('/checkout/callback/NV-PRIV001')->assertForbidden();
    $this->actingAs($other)->get('/checkout/callback/NV-PRIV001')->assertForbidden();
    $this->actingAs($owner)->get('/checkout/callback/NV-PRIV001')->assertOk();
});

it('does not seed a hardcoded default admin user in DatabaseSeeder (T01-05)', function (): void {
    $this->seed(DatabaseSeeder::class);
    expect(User::query()->where('is_admin', true)->count())->toBe(0);
});

it('rejects invalid key on deactivate, logs valid deactivation, and caps staging domains (T01-06)', function (): void {
    Log::spy();
    $issuer = app(LicenseIssuer::class);
    $issuer->rotateSigningKey();
    $issued = $issuer->issueLicense('cap@example.ir', ['builder-pro'], seatLimit: 1);

    $this->postJson('/api/v1/cloud/licenses/deactivate', [
        'license_key' => 'NVR-INVALID-KEY',
        'domain' => 'shop.ir',
    ])->assertStatus(422);

    $issuer->activate($issued['raw_key'], 'shop.ir');
    $this->postJson('/api/v1/cloud/licenses/deactivate', [
        'license_key' => $issued['raw_key'],
        'domain' => 'shop.ir',
    ])->assertOk();

    Log::shouldHaveReceived('info')->atLeast()->once();

    // Staging cap check
    $capped = false;
    for ($i = 1; $i <= 10; $i++) {
        try {
            $issuer->activate($issued['raw_key'], "dev{$i}.example.ir");
        } catch (RuntimeException) {
            $capped = true;
            break;
        }
    }
    expect($capped)->toBeTrue();
    expect(CloudActivation::query()
        ->where('cloud_license_id', $issued['license']->id)
        ->where('is_staging', true)
        ->count()
    )->toBeLessThanOrEqual(5);
});
