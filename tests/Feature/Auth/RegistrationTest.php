<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Create your collector account');
        $response->assertDontSee('name="account_type"', false);
    }

    public function test_new_users_register_as_customer_by_default(): void
    {
        $response = $this->post('/register', [
            'name' => 'Customer User',
            'email' => 'customer@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('shop.index'));

        $user = User::where('email', 'customer@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('customer'));
        $this->assertTrue($user->hasRole('customer'));
        $this->assertFalse($user->hasRole('artist'));
        $this->assertNotNull($user->customer);
    }

    public function test_registration_rejects_direct_artist_or_admin_account_types(): void
    {
        $artistAttempt = $this->post('/register', [
            'name' => 'Direct Artist Attempt',
            'email' => 'artist-attempt@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'account_type' => 'artist',
        ]);

        $artistAttempt->assertSessionHasErrors('account_type');
        $this->assertGuest();

        $adminAttempt = $this->post('/register', [
            'name' => 'Hacker User',
            'email' => 'hacker@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'account_type' => 'admin',
        ]);

        $adminAttempt->assertSessionHasErrors('account_type');
        $this->assertGuest();
    }
}
