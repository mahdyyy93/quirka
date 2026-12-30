<?php

namespace Tests\Feature\Auth;

use App\Mail\LoginCode;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Mail::fake();
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Create your collector account');
        $response->assertDontSee('name="account_type"', false);
        $response->assertDontSee('type="password"', false);
    }

    public function test_new_users_register_as_customer_and_sign_in_with_the_emailed_code(): void
    {
        $response = $this->post('/register', [
            'name' => 'Customer User',
            'email' => 'Customer@Example.com',
        ]);

        $response->assertRedirect(route('login.code'));
        $this->assertGuest();

        $user = User::where('email', 'customer@example.com')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->password);
        $this->assertTrue($user->hasRole('customer'));
        $this->assertFalse($user->hasRole('artist'));
        $this->assertNotNull($user->customer);

        $code = null;
        Mail::assertSent(LoginCode::class, function (LoginCode $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        $this->post('/login/code', ['code' => $code])->assertRedirect(route('shop.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_registration_rejects_direct_artist_or_admin_account_types(): void
    {
        foreach (['artist', 'admin'] as $type) {
            $this->post('/register', [
                'name' => 'Escalation Attempt',
                'email' => "{$type}-attempt@example.com",
                'account_type' => $type,
            ])->assertSessionHasErrors('account_type');
        }

        $this->assertSame(0, User::count());
        $this->assertGuest();
    }
}
