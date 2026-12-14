<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Alpine is bundled once, through resources/js/app.js. If Livewire also injected its own
 * script, the page would run two Alpine instances and wire:click (e.g. the Roles tabs) breaks.
 */
class LayoutScriptsTest extends TestCase
{
    use RefreshDatabase;

    public function test_livewire_page_uses_bundled_script_instead_of_injected_livewire_script(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('roles.index'));

        $response->assertOk();
        $response->assertSee('livewireScriptConfig', false);
        $this->assertDoesNotMatchRegularExpression('/<script[^>]+livewire(\.min)?\.js/', $response->getContent());
    }

    public function test_storefront_page_without_livewire_components_still_gets_the_script_config(): void
    {
        $response = $this->get(route('shop.index'));

        $response->assertOk();
        $response->assertSee('livewireScriptConfig', false);
    }
}
