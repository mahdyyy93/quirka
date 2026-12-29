<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\WhatsAppContact;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_button_is_on_storefront_sign_in_and_back_office_pages_when_a_number_is_set(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        config(['shop.whatsapp_contact' => '010 1234 5678']);

        $this->get(route('shop.index'))->assertOk()->assertSee('https://wa.me/201012345678', false);
        $this->get(route('login'))->assertOk()->assertSee('https://wa.me/201012345678', false);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('artist-applications.index'))->assertOk()->assertSee('https://wa.me/201012345678', false);
    }

    public function test_there_is_no_button_without_a_number(): void
    {
        config(['shop.whatsapp_contact' => null]);

        $this->get(route('shop.index'))->assertOk()->assertDontSee('data-test="whatsapp-contact"', false);
        $this->assertNull(WhatsAppContact::url());
    }

    public function test_the_link_carries_the_number_and_an_encoded_message(): void
    {
        config(['shop.whatsapp_contact' => '+20 101 234 5678']);

        $this->assertSame('https://wa.me/201012345678?text=Hi%20%26%20hello', WhatsAppContact::url('Hi & hello'));
    }

    public function test_the_sell_page_has_an_artist_message_button_in_its_call_to_action(): void
    {
        config(['shop.whatsapp_contact' => '01012345678']);

        $this->get(route('artists.join'))
            ->assertOk()
            ->assertSee('https://wa.me/201012345678?text='.rawurlencode("Hi Quirka, I'm an artist interested in selling on Quirka."), false);
    }
}
