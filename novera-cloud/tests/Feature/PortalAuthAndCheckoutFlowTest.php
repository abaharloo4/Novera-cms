<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cloud\Actions\LicenseIssuer;
use App\Cloud\Models\CloudActivation;
use App\Cloud\Models\CloudOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

final class PortalAuthAndCheckoutFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_register_on_portal_and_password_toggle_is_rendered(): void
    {
        $this->get(route('portal.register.show'))
            ->assertOk()
            ->assertSee('x-data="passwordToggle"', false);

        $response = $this->post(route('portal.register'), [
            'name' => 'مریم کریمی',
            'email' => 'maryam@example.ir',
            'password' => 'SecretPass123',
            'password_confirmation' => 'SecretPass123',
        ]);

        $response->assertRedirect(route('portal.index'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'maryam@example.ir')->firstOrFail();
        $this->assertFalse($user->is_admin);
    }

    public function test_register_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'dup@example.ir']);

        $this->post(route('portal.register'), [
            'name' => 'کاربر تکراری',
            'email' => 'dup@example.ir',
            'password' => 'SecretPass123',
            'password_confirmation' => 'SecretPass123',
        ])->assertSessionHasErrors('email');
    }

    public function test_login_supports_safe_local_redirect_back_to_checkout(): void
    {
        User::factory()->create([
            'email' => 'buyer@example.ir',
            'password' => Hash::make('SecretPass123'),
        ]);

        $this->get(route('checkout.show', 'builder-pro-single'))
            ->assertOk()
            ->assertSee('x-data="checkoutAuth"', false)
            ->assertSee('x-data="passwordToggle"', false);

        $this->post(route('portal.login'), [
            'email' => 'buyer@example.ir',
            'password' => 'SecretPass123',
            'redirect_to' => '/checkout/builder-pro-single',
        ])->assertRedirect('/checkout/builder-pro-single');

        $this->post(route('portal.logout'));

        $this->post(route('portal.login'), [
            'email' => 'buyer@example.ir',
            'password' => 'SecretPass123',
            'redirect_to' => '//evil.example.com',
        ])->assertRedirect(route('portal.index'));
    }

    public function test_password_reset_flow_updates_user_password(): void
    {
        $user = User::factory()->create([
            'email' => 'reset@example.ir',
            'password' => Hash::make('OldPass123'),
        ]);

        $this->get(route('portal.password.request'))->assertOk();
        $this->post(route('portal.password.email'), ['email' => 'reset@example.ir'])
            ->assertSessionHas('status');

        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => 'reset@example.ir']))
            ->assertOk()
            ->assertSee('x-data="passwordToggle"', false);

        $this->post(route('portal.password.update'), [
            'token' => $token,
            'email' => 'reset@example.ir',
            'password' => 'NewSecretPass123',
            'password_confirmation' => 'NewSecretPass123',
        ])->assertRedirect(route('portal.index'));

        $this->assertTrue(Hash::check('NewSecretPass123', (string) $user->fresh()?->password));
    }

    public function test_login_falls_back_to_core_credentials_when_configured(): void
    {
        config()->set('services.novera_core.url', 'http://127.0.0.1:8000');
        config()->set('services.novera_core.internal_secret', 'test_secret');

        Http::fake([
            'http://127.0.0.1:8000/api/v1/internal/verify-member' => Http::response([
                'valid' => true,
                'name' => 'کاربر هسته',
                'email' => 'coreuser@example.ir',
            ], 200),
        ]);

        $this->post(route('portal.login'), [
            'email' => 'coreuser@example.ir',
            'password' => 'CoreSecret123',
        ])->assertRedirect(route('portal.index'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'coreuser@example.ir', 'is_admin' => false]);
    }

    public function test_checkout_with_domain_auto_activates_issued_license(): void
    {
        app(LicenseIssuer::class)->rotateSigningKey();

        $response = $this->post(route('checkout.store', 'builder-pro-single'), [
            'customer_name' => 'خریدار دامنه',
            'customer_email' => 'domainbuyer@example.ir',
            'domain' => 'https://myshop.ir/',
            'password' => 'BuyerPass123',
            'gateway' => 'sandbox',
        ]);

        $order = CloudOrder::query()->where('customer_email', 'domainbuyer@example.ir')->firstOrFail();
        $this->assertSame('myshop.ir', $order->domain);

        $response->assertRedirect();
        $this->followRedirects($response)
            ->assertOk()
            ->assertSee('myshop.ir');

        $this->assertDatabaseHas('cloud_activations', [
            'cloud_license_id' => $order->fresh()?->cloud_license_id,
            'domain' => 'myshop.ir',
            'status' => 'active',
        ]);
    }
}
