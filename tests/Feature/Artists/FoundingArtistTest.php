<?php

namespace Tests\Feature\Artists;

use App\Livewire\Admin\ArtistApplicationManager;
use App\Livewire\SellYourDesigns;
use App\Models\ArtistApplication;
use App\Models\ArtistProgramSetting;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\ArtistApplicationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\CreatesListings;
use Tests\TestCase;

class FoundingArtistTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->admin = User::factory()->admin()->create();
    }

    private function setLimit(int $limit): void
    {
        ArtistProgramSetting::current()->update(['founding_artist_limit' => $limit]);
    }

    private function approveNewApplicant(): User
    {
        $applicant = User::factory()->create(['role' => 'customer']);
        $application = ArtistApplication::factory()->create(['user_id' => $applicant->id]);

        app(ArtistApplicationService::class)->approve($application, $this->admin);

        return $applicant->fresh();
    }

    public function test_approved_artists_become_founding_artists_until_the_limit_is_reached(): void
    {
        $this->setLimit(2);

        $first = $this->approveNewApplicant();
        $second = $this->approveNewApplicant();
        $third = $this->approveNewApplicant();

        $this->assertTrue($first->isFoundingArtist());
        $this->assertTrue($second->isFoundingArtist());
        $this->assertFalse($third->isFoundingArtist());
        $this->assertTrue($third->isArtist());
    }

    public function test_lowering_the_limit_keeps_existing_badges(): void
    {
        $this->setLimit(2);
        $first = $this->approveNewApplicant();
        $second = $this->approveNewApplicant();

        $this->setLimit(1);
        $third = $this->approveNewApplicant();

        $this->assertTrue($first->fresh()->isFoundingArtist());
        $this->assertTrue($second->fresh()->isFoundingArtist());
        $this->assertFalse($third->isFoundingArtist());
    }

    public function test_the_badge_shows_on_the_artist_design_and_listing_pages(): void
    {
        $founding = User::factory()->create(['role' => 'artist']);
        $founding->forceFill(['founding_artist_at' => now()])->save();
        [$listing] = $this->makeLiveListing(artist: $founding);

        $this->get(route('shop.artist', $founding))->assertOk()->assertSee('Founding Artist');
        $this->get(route('shop.design', $listing->design))->assertOk()->assertSee('Founding Artist');
        $this->get(route('shop.listing', $listing))->assertOk()->assertSee('Founding Artist');
    }

    public function test_other_artists_get_no_badge(): void
    {
        [$listing] = $this->makeLiveListing();

        $this->get(route('shop.artist', $listing->design->user))->assertOk()->assertDontSee('data-test="founding-artist-badge"', false);
        $this->get(route('shop.listing', $listing))->assertOk()->assertDontSee('data-test="founding-artist-badge"', false);
    }

    public function test_the_sell_page_section_shows_only_while_spots_are_open_and_never_shows_the_number(): void
    {
        $this->setLimit(7919);

        $this->get(route('artists.join'))
            ->assertOk()
            ->assertSee('Become a Founding Artist')
            ->assertSee('After your first sale, we print one of your designs for you, free')
            ->assertDontSeeText('7919');

        $this->setLimit(0);

        $this->get(route('artists.join'))->assertOk()->assertDontSee('Become a Founding Artist');
    }

    public function test_an_admin_can_change_the_limit(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ArtistApplicationManager::class)
            ->set('foundingArtistLimit', 5)
            ->call('saveFoundingArtistLimit')
            ->assertHasNoErrors();

        $this->assertSame(5, ArtistProgramSetting::current()->founding_artist_limit);
    }

    public function test_the_limit_is_validated(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ArtistApplicationManager::class)
            ->set('foundingArtistLimit', -1)
            ->call('saveFoundingArtistLimit')
            ->assertHasErrors('foundingArtistLimit');

        $this->assertSame(ArtistProgramSetting::DEFAULT_FOUNDING_ARTIST_LIMIT, ArtistProgramSetting::current()->founding_artist_limit);
    }

    public function test_a_reviewer_without_the_approve_permission_cannot_change_the_limit(): void
    {
        $role = Role::create(['name' => 'viewer', 'guard_name' => 'web']);
        $role->syncPermissions(Permission::whereIn('name', ['artist-applications.index'])->get());
        $viewer = User::factory()->create(['role' => 'viewer']);

        Livewire::actingAs($viewer)
            ->test(ArtistApplicationManager::class)
            ->set('foundingArtistLimit', 99)
            ->call('saveFoundingArtistLimit')
            ->assertForbidden();

        $this->assertSame(ArtistProgramSetting::DEFAULT_FOUNDING_ARTIST_LIMIT, ArtistProgramSetting::current()->founding_artist_limit);
    }

    public function test_the_migration_backfills_the_first_approved_artists(): void
    {
        $earliest = User::factory()->create(['role' => 'artist']);
        $later = User::factory()->create(['role' => 'artist']);
        ArtistApplication::factory()->create(['user_id' => $later->id, 'status' => 'approved', 'reviewed_at' => now()->subDay()]);
        ArtistApplication::factory()->create(['user_id' => $earliest->id, 'status' => 'approved', 'reviewed_at' => now()->subDays(5)]);
        $migration = require database_path('migrations/2026_12_29_124127_add_founding_artist_at_to_users_table.php');
        $migration->down();

        $migration->up();

        $this->assertSame(2, DB::table('users')->whereNotNull('founding_artist_at')->count());
        $this->assertNotNull($earliest->fresh()->founding_artist_at);
    }

    public function test_the_sell_page_lists_the_tools_artists_get(): void
    {
        Livewire::test(SellYourDesigns::class)
            ->assertSee('Tools you get')
            ->assertSee('Your own discount codes')
            ->assertSee('Wallet & Instapay payouts');
    }
}
