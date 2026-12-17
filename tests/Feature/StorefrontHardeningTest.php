<?php

namespace Tests\Feature;

use App\Models\Design;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_responses_carry_a_content_security_policy_and_hsts_only_over_https(): void
    {
        $plain = $this->get('/');
        $csp = (string) $plain->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString('https://fonts.bunny.net', $csp);
        $plain->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_checkout_requires_a_verified_email(): void
    {
        $unverified = User::factory()->unverified()->create();

        $this->actingAs($unverified)->get(route('checkout.show'))->assertRedirect(route('verification.notice'));
        $this->actingAs($unverified)->post(route('checkout.store'))->assertRedirect(route('verification.notice'));

        // A verified customer gets past the gate (an empty cart then sends them back to the cart).
        $this->actingAs(User::factory()->create())->get(route('checkout.show'))->assertRedirect(route('cart.index'));
    }

    public function test_placing_orders_is_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->actingAs($user)->post(route('checkout.store'))->assertStatus(302);
        }

        $this->actingAs($user)->post(route('checkout.store'))->assertStatus(429);
    }

    public function test_registration_and_cart_changes_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post(route('register'), [])->assertSessionHasErrors();
        }
        $this->post(route('register'), [])->assertStatus(429);

        for ($attempt = 0; $attempt < 120; $attempt++) {
            $this->delete(route('cart.remove', 'lv1'))->assertStatus(302);
        }
        $this->delete(route('cart.remove', 'lv1'))->assertStatus(429);
    }

    public function test_secrets_are_not_serialised(): void
    {
        $user = User::factory()->create(['two_factor_secret' => 'SECRET', 'two_factor_recovery_codes' => '["code"]']);
        $design = Design::factory()->create(['original_path' => 'designs/private/original.png', 'rejection_reason' => 'Blurry']);

        $serialised = json_encode([$user->toArray(), $design->toArray()]);

        $this->assertStringNotContainsString('SECRET', $serialised);
        $this->assertStringNotContainsString('recovery', $serialised);
        $this->assertStringNotContainsString('designs/private/original.png', $serialised);
        $this->assertStringNotContainsString('Blurry', $serialised);
        $this->assertSame('Blurry', $design->rejection_reason);
    }
}
