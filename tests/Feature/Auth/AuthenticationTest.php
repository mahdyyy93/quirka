<?php

namespace Tests\Feature\Auth;

use App\Mail\LoginCode;
use App\Models\User;
use App\Services\Auth\EmailLogin;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function requestCodeFor(string $email): string
    {
        $this->post('/login', ['email' => $email])->assertRedirect(route('login.code'));

        $code = null;
        Mail::assertSent(LoginCode::class, function (LoginCode $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        return (string) $code;
    }

    public function test_login_screen_has_no_password_field(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('type="password"', false);
    }

    public function test_users_sign_in_with_the_emailed_code(): void
    {
        $user = User::factory()->create();

        $code = $this->requestCodeFor($user->email);

        $response = $this->post('/login/code', ['code' => $code]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('shop.index'));
    }

    public function test_artists_land_on_their_designs_after_signing_in(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $artist = User::factory()->artist()->create();

        $this->post('/login/code', ['code' => $this->requestCodeFor($artist->email)])
            ->assertRedirect(route('designs.index'));
    }

    public function test_a_wrong_code_does_not_sign_in(): void
    {
        $user = User::factory()->create();
        $code = $this->requestCodeFor($user->email);

        $this->post('/login/code', ['code' => $code === '000000' ? '111111' : '000000'])->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_a_password_alone_no_longer_signs_in(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-password']);

        $this->assertGuest();
    }

    public function test_unknown_emails_get_the_same_response_and_no_mail(): void
    {
        $this->post('/login', ['email' => 'nobody@example.com'])
            ->assertRedirect(route('login.code'))
            ->assertSessionHas('status');

        Mail::assertNothingSent();
    }

    public function test_signing_in_with_a_code_verifies_the_email(): void
    {
        $user = User::factory()->unverified()->create();

        $this->post('/login/code', ['code' => $this->requestCodeFor($user->email)]);

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_code_requests_are_throttled_per_email(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < EmailLogin::SENDS_PER_EMAIL; $i++) {
            $this->post('/login', ['email' => $user->email]);
        }

        $this->post('/login', ['email' => $user->email])->assertSessionHasErrors('email');
    }

    public function test_code_requests_are_not_throttled_locally(): void
    {
        $this->app['env'] = 'local';
        $user = User::factory()->create();

        for ($i = 0; $i <= EmailLogin::SENDS_PER_EMAIL; $i++) {
            app(EmailLogin::class)->sendCode($user->email, '127.0.0.1');
        }

        Mail::assertSent(LoginCode::class, EmailLogin::SENDS_PER_EMAIL + 1);
    }

    public function test_local_log_mailer_logs_only_email_operation_and_code(): void
    {
        $this->app['env'] = 'local';
        config(['mail.default' => 'log']);
        Log::spy();
        $user = User::factory()->create();

        app(EmailLogin::class)->sendCode($user->email, '127.0.0.1');

        Log::shouldHaveReceived('info')->once()->withArgs(fn (string $message, array $context): bool => $message === 'Sign-in code'
            && array_keys($context) === ['email', 'operation', 'code']
            && $context['email'] === $user->email
            && $context['operation'] === 'login');
        Mail::assertNothingSent();
    }

    public function test_a_signed_login_link_works_once(): void
    {
        $user = User::factory()->unverified()->create();
        $link = app(EmailLogin::class)->linkFor($user);

        $this->get($link)->assertRedirect(route('shop.index'));
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        $this->post('/logout');
        $this->get($link)->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_an_expired_login_link_is_refused(): void
    {
        $user = User::factory()->create();
        $link = app(EmailLogin::class)->linkFor($user);

        $this->travel(EmailLogin::LINK_TTL_HOURS + 1)->hours();

        $this->get($link)->assertForbidden();
        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
