<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class MemberAccountFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_register_and_access_account_dashboard(): void
    {
        $this->get(route('novera.account.register'))
            ->assertOk()
            ->assertSee('x-data="passwordToggle"', false);

        $response = $this->post(route('novera.account.register.store'), [
            'name' => 'سارا محمدی',
            'email' => 'sara@example.ir',
            'mobile' => '09123456789',
            'password' => 'MemberPass123',
            'password_confirmation' => 'MemberPass123',
        ]);

        $response->assertRedirect(route('novera.account.index'));
        $this->assertAuthenticated('member');

        $this->get(route('novera.account.index'))
            ->assertOk()
            ->assertSee('سارا محمدی')
            ->assertSee('x-data="passwordToggle"', false);
    }

    public function test_member_can_login_with_mobile_or_email_and_update_profile_and_password(): void
    {
        $member = Member::query()->create([
            'name' => 'امیر حسینی',
            'email' => 'amir@example.ir',
            'mobile' => '09121112233',
            'password' => 'OldPass123',
            'status' => 'active',
            'locale' => 'fa',
        ]);

        $this->post(route('novera.account.login.store'), [
            'login' => '09121112233',
            'password' => 'OldPass123',
        ])->assertRedirect(route('novera.account.index'));

        $this->assertAuthenticatedAs($member, 'member');

        $this->post(route('novera.account.profile.update'), [
            'name' => 'امیررضا حسینی',
            'email' => 'amir@example.ir',
            'mobile' => '09121112233',
        ])->assertSessionHas('status');

        $this->assertSame('امیررضا حسینی', $member->fresh()?->name);

        $this->post(route('novera.account.password.update'), [
            'current_password' => 'OldPass123',
            'password' => 'NewMemberPass123',
            'password_confirmation' => 'NewMemberPass123',
        ])->assertSessionHas('status');

        $this->assertTrue(Hash::check('NewMemberPass123', (string) $member->fresh()?->password));

        $this->post(route('novera.account.logout'))
            ->assertRedirect(route('novera.home'));
        $this->assertGuest('member');
    }

    public function test_internal_verify_member_endpoint_validates_hmac_and_credentials(): void
    {
        config()->set('services.novera_cloud.internal_secret', 'test_secret_key');

        Member::query()->create([
            'name' => 'زهرا رضایی',
            'email' => 'zahra@example.ir',
            'password' => 'CorePass123',
            'status' => 'active',
            'locale' => 'fa',
        ]);

        $payload = json_encode(['email' => 'zahra@example.ir', 'password' => 'CorePass123'], JSON_THROW_ON_ERROR);
        $sig = hash_hmac('sha256', $payload, 'test_secret_key');

        $this->call('POST', '/api/v1/internal/verify-member', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_NOVERA_SIGNATURE' => $sig,
        ], $payload)
            ->assertOk()
            ->assertJson(['valid' => true, 'email' => 'zahra@example.ir']);

        $this->call('POST', '/api/v1/internal/verify-member', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_NOVERA_SIGNATURE' => 'invalid',
        ], $payload)->assertStatus(403);
    }
}
