<?php

namespace Tests\Feature\Discounts;

use App\Livewire\Admin\DiscountCodeManager;
use App\Livewire\Artist\DiscountCodes;
use App\Models\DiscountCode;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DiscountCodePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function artist(): User
    {
        Storage::fake('public');

        return User::factory()->artist()->create(['profile_photo_path' => 'profile-photos/a.jpg']);
    }

    public function test_an_artist_creates_a_code_for_their_own_designs(): void
    {
        $artist = $this->artist();

        Livewire::actingAs($artist)->test(DiscountCodes::class)
            ->set('code', ' sara10 ')
            ->set('type', 'percent')
            ->set('value', 15)
            ->call('create')
            ->assertHasNoErrors()
            ->assertSee('SARA10')
            ->assertSee(route('shop.artist', $artist).'?code=SARA10');

        $code = DiscountCode::firstOrFail();
        $this->assertSame($artist->id, $code->artist_id);
        $this->assertEquals(15.00, (float) $code->value);
    }

    public function test_an_artist_code_is_limited_in_percent_and_number(): void
    {
        config(['shop.discounts.artist_max_percent' => 30, 'shop.discounts.artist_max_active_codes' => 1]);
        $artist = $this->artist();

        Livewire::actingAs($artist)->test(DiscountCodes::class)
            ->set('code', 'TOOBIG')->set('value', 31)->call('create')
            ->assertHasErrors('value');

        DiscountCode::factory()->forArtist($artist)->create();

        Livewire::actingAs($artist)->test(DiscountCodes::class)
            ->set('code', 'SECOND')->set('value', 10)->call('create')
            ->assertHasErrors('code');
        $this->assertFalse(DiscountCode::where('code', 'SECOND')->exists());
    }

    public function test_an_artist_cannot_turn_off_another_artists_code(): void
    {
        $code = DiscountCode::factory()->forArtist(User::factory()->artist()->create())->create();

        try {
            Livewire::actingAs($this->artist())->test(DiscountCodes::class)->call('toggle', $code->id);
            $this->fail('Toggling another artist\'s code should not find it.');
        } catch (ModelNotFoundException) {
            // Expected: the code is looked up among the artist's own codes only.
        }

        $this->assertTrue($code->fresh()->is_active);
    }

    public function test_customers_cannot_open_the_artist_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'customer']))
            ->get(route('artist.discount-codes'))
            ->assertForbidden();
    }

    public function test_an_admin_creates_a_platform_code_and_can_turn_off_any_code(): void
    {
        $admin = User::factory()->admin()->create();
        $artistCode = DiscountCode::factory()->forArtist(User::factory()->artist()->create())->create();

        Livewire::actingAs($admin)->test(DiscountCodeManager::class)
            ->set('code', 'launch15')
            ->set('value', 15)
            ->call('create')
            ->assertHasNoErrors()
            ->call('toggle', $artistCode->id);

        $this->assertNull(DiscountCode::where('code', 'LAUNCH15')->value('artist_id'));
        $this->assertFalse($artistCode->fresh()->is_active);
    }

    public function test_a_manager_can_view_codes_but_not_create_or_change_them(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $code = DiscountCode::factory()->create(['code' => 'SEEME']);

        $this->actingAs($manager)->get(route('discount-codes.index'))->assertOk()->assertSee('SEEME');

        Livewire::actingAs($manager)->test(DiscountCodeManager::class)
            ->set('code', 'NOPE15')->call('create')->assertForbidden();
        Livewire::actingAs($manager)->test(DiscountCodeManager::class)
            ->call('toggle', $code->id)->assertForbidden();

        $this->assertTrue($code->fresh()->is_active);
        $this->assertFalse(DiscountCode::where('code', 'NOPE15')->exists());
    }

    public function test_admins_can_filter_codes_by_who_pays_for_them(): void
    {
        DiscountCode::factory()->create(['code' => 'QUIRKA10']);
        DiscountCode::factory()->forArtist(User::factory()->artist()->create())->create(['code' => 'SARA10']);

        Livewire::actingAs(User::factory()->admin()->create())->test(DiscountCodeManager::class)
            ->assertSee('QUIRKA10')->assertSee('SARA10')
            ->set('owner', 'platform')
            ->assertSee('QUIRKA10')->assertDontSee('SARA10')
            ->set('owner', 'artist')
            ->assertSee('SARA10')->assertDontSee('QUIRKA10');
    }

    public function test_artists_cannot_open_the_admin_page(): void
    {
        $this->actingAs($this->artist())->get(route('discount-codes.index'))->assertForbidden();
    }
}
