<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PhoneAndGoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private function googleOn(): void
    {
        config(['services.google.client_id' => 'cid', 'services.google.client_secret' => 'sec', 'services.google.redirect' => null]);
    }

    public function test_login_with_phone_number_in_any_format(): void
    {
        $user = User::factory()->create(['whatsapp_phone' => '081234567890']);

        foreach (['081234567890', '+62 812-3456-7890', '6281234567890'] as $input) {
            $this->post('/logout');
            $this->post('/login', ['email' => $input, 'password' => 'password'])->assertRedirect(route('dashboard', absolute: false));
            $this->assertAuthenticatedAs($user);
        }
    }

    public function test_phone_login_fails_for_wrong_password_unknown_or_ambiguous_number(): void
    {
        User::factory()->create(['whatsapp_phone' => '081234567890']);
        $this->post('/login', ['email' => '081234567890', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => '089999999999', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        User::factory()->create(['whatsapp_phone' => '082111111111']);
        User::factory()->create(['whatsapp_phone' => '+6282111111111']); // data lama duplikat
        $this->post('/login', ['email' => '082111111111', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_email_login_still_works_and_register_normalizes_and_rejects_duplicate_phone(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('dashboard', absolute: false));
        $this->post('/logout');

        $data = ['name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'Password123!', 'password_confirmation' => 'Password123!', 'role' => 'buyer', 'whatsapp_phone' => '+62 812 0000 1111'];
        $this->post('/register', $data)->assertRedirect(route('dashboard', absolute: false));
        $this->assertSame('08120000111'.'1', User::where('email', 'budi@example.com')->value('whatsapp_phone'));
        $this->post('/logout');

        $this->post('/register', array_merge($data, ['email' => 'lain@example.com', 'whatsapp_phone' => '081200001111']))->assertSessionHasErrors('whatsapp_phone');
        $this->assertDatabaseMissing('users', ['email' => 'lain@example.com']);
    }

    public function test_google_button_hidden_and_route_404_when_not_configured(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);
        $this->get('/login')->assertOk()->assertDontSee('Lanjutkan dengan Google');
        $this->get('/auth/google')->assertNotFound();
    }

    public function test_google_redirect_sets_state_and_points_to_google(): void
    {
        $this->googleOn();
        $this->get('/login')->assertOk()->assertSee('Lanjutkan dengan Google');
        $res = $this->get('/auth/google');
        $res->assertRedirectContains('https://accounts.google.com/o/oauth2/v2/auth');
        $this->assertNotNull(session('google_oauth_state'));
    }

    public function test_google_callback_rejects_bad_state(): void
    {
        $this->googleOn();
        Http::fake();
        $this->withSession(['google_oauth_state' => 'abc'])->get('/auth/google/callback?code=x&state=zzz')->assertRedirect('/login');
        $this->assertGuest();
        Http::assertNothingSent();
    }

    private function fakeGoogle(array $profile): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok']),
            'openidconnect.googleapis.com/*' => Http::response($profile),
        ]);
    }

    public function test_existing_user_is_linked_and_logged_in_by_verified_google_email(): void
    {
        $this->googleOn();
        $user = User::factory()->create(['email' => 'ani@example.com']);
        $this->fakeGoogle(['sub' => 'g-123', 'email' => 'ani@example.com', 'email_verified' => true, 'name' => 'Ani']);

        $this->withSession(['google_oauth_state' => 's'])->get('/auth/google/callback?code=x&state=s')->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
        $this->assertSame('g-123', $user->fresh()->google_id);
    }

    public function test_unverified_google_email_is_rejected(): void
    {
        $this->googleOn();
        User::factory()->create(['email' => 'ani@example.com']);
        $this->fakeGoogle(['sub' => 'g-123', 'email' => 'ani@example.com', 'email_verified' => false, 'name' => 'Ani']);

        $this->withSession(['google_oauth_state' => 's'])->get('/auth/google/callback?code=x&state=s')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_new_google_user_picks_role_then_account_is_created(): void
    {
        $this->googleOn();
        $this->fakeGoogle(['sub' => 'g-999', 'email' => 'baru@example.com', 'email_verified' => true, 'name' => 'Baru']);

        $this->withSession(['google_oauth_state' => 's'])->get('/auth/google/callback?code=x&state=s')->assertRedirect(route('auth.google.complete'));
        $this->assertGuest();
        $this->get('/auth/google/complete')->assertOk()->assertSee('baru@example.com');

        $this->post('/auth/google/complete', ['role' => 'seller', 'whatsapp_phone' => '0813 1111 2222'])->assertRedirect(route('dashboard', absolute: false));
        $user = User::where('email', 'baru@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('seller', $user->role);
        $this->assertSame('g-999', $user->google_id);
        $this->assertSame('081311112222', $user->whatsapp_phone);
        $this->assertAuthenticatedAs($user);
    }

    public function test_complete_page_requires_pending_google_session(): void
    {
        $this->get('/auth/google/complete')->assertRedirect('/login');
        $this->post('/auth/google/complete', ['role' => 'buyer'])->assertRedirect('/login');
    }
}
