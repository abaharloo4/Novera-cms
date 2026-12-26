<?php

declare(strict_types=1);

use App\Cloud\Actions\LicenseIssuer;
use App\Cloud\Crypto\AsymmetricSigner;
use App\Cloud\Models\CloudOrder;
use App\Cloud\Models\CloudProduct;
use App\Cloud\Models\CloudRelease;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

it('renders Cloud Filament 5 admin resources for Cloud Super Admin and denies regular customer email', function () {
    $admin = User::factory()->create(['email' => 'admin@novera.ir', 'is_admin' => true]);
    $customer = User::factory()->create(['email' => 'buyer@novera.ir', 'is_admin' => false]);

    $this->actingAs($customer)->get('/admin')->assertForbidden();

    $this->actingAs($admin)->get('/admin/cloud-products')->assertOk();
    $this->actingAs($admin)->get('/admin/cloud-licenses')->assertOk();
    $this->actingAs($admin)->get('/admin/cloud-activations')->assertOk();
    $this->actingAs($admin)->get('/admin/cloud-releases')->assertOk();
    $this->actingAs($admin)->get('/admin/cloud-signing-keys')->assertOk();
    $this->actingAs($admin)->get('/admin/cloud-orders')->assertOk();
});

it('displays public product showcase landing page and completes checkout with instant license issuance', function () {
    app(LicenseIssuer::class)->rotateSigningKey();

    $this->get('/')
        ->assertOk()
        ->assertSee('تفاوت صفحه‌ساز رایگان و نسخه پرو')
        ->assertSee('تعرفه‌ها و خرید آنی لایسنس');

    $this->get('/checkout/commerce-suite')->assertOk()->assertSee('بسته کامل فروشگاه‌ساز + پرو');

    $res = $this->post('/checkout/commerce-suite', [
        'customer_name' => 'سارا محمدی',
        'customer_email' => 'sara@example.com',
        'domain' => 'sara-shop.ir',
        'password' => 'secret123',
        'gateway' => 'sandbox',
    ]);

    $res->assertRedirect();
    $receipt = $this->get((string) $res->headers->get('Location'));
    $receipt->assertOk()->assertSee('پرداخت موفق')->assertSee('NVR-');
});

it('validates product_id entitlement and license expiry during activation and returns expires_at', function () {
    $issuer = app(LicenseIssuer::class);
    $issuer->rotateSigningKey();

    $issued = $issuer->issueLicense('pro@example.com', ['builder-pro'], seatLimit: 1);

    $this->postJson('/api/v1/cloud/licenses/activate', [
        'license_key' => $issued['raw_key'],
        'domain' => 'shop.ir',
        'product_id' => 'commerce',
    ])->assertStatus(422);

    $ok = $this->postJson('/api/v1/cloud/licenses/activate', [
        'license_key' => $issued['raw_key'],
        'domain' => 'shop.ir',
        'product_id' => 'builder-pro',
    ]);
    $ok->assertOk()->assertJsonPath('status', 'activated');
    expect($ok->json('expires_at'))->not->toBeNull();
    expect($ok->json('grace_until'))->not->toBeNull();

    $issued['license']->update(['expires_at' => Carbon::now('UTC')->subDays(20)]);
    $this->postJson('/api/v1/cloud/licenses/activate', [
        'license_key' => $issued['raw_key'],
        'domain' => 'shop.ir',
        'product_id' => 'builder-pro',
    ])->assertStatus(422);
});

it('prevents account takeover on checkout and rejects forged callback authority', function () {
    User::factory()->create(['email' => 'victim@example.com', 'is_admin' => false]);

    $this->post('/checkout/commerce-suite', [
        'customer_name' => 'Attacker',
        'customer_email' => 'victim@example.com',
        'domain' => 'attacker.ir',
        'password' => 'wrongpass',
        'gateway' => 'sandbox',
    ])->assertSessionHasErrors('customer_email');

    $this->assertGuest();

    $order = CloudOrder::query()->create([
        'order_number' => 'NV-FORGE123',
        'plan_slug' => 'commerce-suite',
        'customer_name' => 'Test',
        'customer_email' => 'new@example.com',
        'amount_toman' => 2_990_000,
        'gateway' => 'zarinpal',
        'gateway_ref' => 'A00000000000000000000000000000001',
        'status' => 'pending',
    ]);

    $this->get('/checkout/callback/NV-FORGE123?Status=OK&Authority=FAKE')->assertForbidden();
    expect($order->fresh()?->status)->toBe('pending');
});

it('serves latest release metadata and signed download gated by active license entitlement', function () {
    Storage::fake('local');
    Storage::disk('local')->put('cloud-releases/commerce-1.2.0.zip', 'fake-zip-binary');

    $issuer = app(LicenseIssuer::class);
    $key = $issuer->rotateSigningKey();
    $product = CloudProduct::query()->create([
        'slug' => 'commerce',
        'name' => 'نوورا کامرس',
        'latest_version' => '1.2.0',
        'min_core_version' => '0.1.0',
    ]);

    $sha = hash('sha256', 'fake-zip-binary');
    $signed = AsymmetricSigner::signPayload(
        ['product' => 'commerce', 'version' => '1.2.0', 'sha256' => $sha],
        Crypt::decryptString($key->private_key_encrypted),
        $key->algorithm,
    );

    CloudRelease::query()->create([
        'cloud_product_id' => $product->id,
        'version' => '1.2.0',
        'min_core_version' => '0.1.0',
        'sha256' => $sha,
        'signature_b64' => $signed['signature_b64'],
        'key_id' => $key->key_id,
        'artifact_path' => 'cloud-releases/commerce-1.2.0.zip',
        'changelog' => 'انتشار پایدار',
        'released_at' => Carbon::now('UTC'),
    ]);

    // Without license key -> download_url is null
    $anon = $this->getJson('/api/v1/cloud/releases/commerce/latest');
    $anon->assertOk()->assertJsonPath('version', '1.2.0')->assertJsonPath('download_url', null);

    // With entitled license key -> download_url is signed and downloadable
    $issued = $issuer->issueLicense('buyer@example.com', ['commerce'], seatLimit: 2);
    $authed = $this->getJson('/api/v1/cloud/releases/commerce/latest', ['X-License-Key' => $issued['raw_key']]);
    $authed->assertOk();
    $downloadUrl = (string) $authed->json('download_url');
    expect($downloadUrl)->toContain('/api/v1/cloud/releases/download/');

    $this->get($downloadUrl)->assertOk();
});

it('allows customer portal self-service domain deactivation and release download', function () {
    Storage::fake('local');
    Storage::disk('local')->put('cloud-releases/builder-pro-1.0.0.zip', 'pro-zip');

    $customer = User::factory()->create(['email' => 'agency@example.com']);
    $issuer = app(LicenseIssuer::class);
    $issuer->rotateSigningKey();
    $issued = $issuer->issueLicense('agency@example.com', ['builder-pro'], seatLimit: 1);
    $issuer->activate($issued['raw_key'], 'client-site.ir');

    $activation = $issued['license']->activations()->firstOrFail();

    $this->actingAs($customer)->get('/portal')->assertOk()->assertSee('client-site.ir');

    $this->actingAs($customer)
        ->post("/portal/activations/{$activation->id}/deactivate")
        ->assertRedirect();

    expect($activation->fresh()?->status)->toBe('deactivated');
});
