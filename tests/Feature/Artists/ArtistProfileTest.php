<?php

namespace Tests\Feature\Artists;

use App\Livewire\Artist\PublicProfile;
use App\Models\ArtistApplication;
use App\Models\ArtistProfile;
use App\Models\User;
use App\Services\ArtistApplicationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ArtistProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake(User::profilePhotoDisk());
    }

    private function artistWithProfile(array $profile = [], string $name = 'Sara Adel'): User
    {
        $artist = User::factory()->create(['role' => 'artist', 'name' => $name]);
        ArtistProfile::factory()->for($artist)->create($profile + ['handle' => 'sara-adel']);

        return $artist->fresh();
    }

    public function test_approval_creates_a_profile_from_the_application(): void
    {
        User::factory()->create(['role' => 'artist', 'name' => 'Sara Adel'])
            ->artistProfile()->create(['handle' => 'sara-adel']);
        $applicant = User::factory()->create(['role' => 'customer', 'name' => 'Sara Adel']);
        $application = ArtistApplication::factory()->create([
            'user_id' => $applicant->id,
            'short_bio' => 'I paint Cairo rooftops.',
            'portfolio_links' => [['platform' => 'Instagram', 'url' => 'https://instagram.com/sara']],
        ]);

        app(ArtistApplicationService::class)->approve($application, User::factory()->admin()->create());

        $profile = $applicant->fresh()->artistProfile;
        $this->assertSame('sara-adel-2', $profile->handle);
        $this->assertSame('I paint Cairo rooftops.', $profile->bio);
        $this->assertSame('https://instagram.com/sara', $profile->links()[0]['url']);
    }

    public function test_the_migration_creates_profiles_for_approved_artists(): void
    {
        $artist = User::factory()->create(['role' => 'artist', 'name' => '7 Seas']);
        ArtistApplication::factory()->approved()->create(['user_id' => $artist->id, 'short_bio' => 'Sea prints.']);
        $migration = require database_path('migrations/2026_12_29_140212_create_artist_profiles_table.php');
        $migration->down();

        $migration->up();

        $profile = DB::table('artist_profiles')->where('user_id', $artist->id)->first();
        $this->assertSame('artist-7-seas', $profile->handle);
        $this->assertSame('Sea prints.', $profile->bio);
    }

    public function test_the_public_page_shows_the_profile(): void
    {
        $artist = $this->artistWithProfile([
            'bio' => 'I paint Cairo rooftops.',
            'location' => 'Alexandria',
            'portfolio_links' => [['platform' => 'Behance', 'url' => 'https://behance.net/sara']],
            'cover_image_path' => 'artist-covers/cover.jpg',
        ]);
        $artist->forceFill(['founding_artist_at' => now(), 'profile_photo_path' => 'profile-photos/sara.jpg'])->save();
        ArtistApplication::factory()->approved()->create(['user_id' => $artist->id, 'reviewed_at' => '2026-03-10']);

        $this->get('/artists/sara-adel')
            ->assertOk()
            ->assertSee('I paint Cairo rooftops.')
            ->assertSee('Alexandria')
            ->assertSee('href="https://behance.net/sara" target="_blank" rel="noopener noreferrer nofollow ugc"', false)
            ->assertSee('Founding Artist')
            ->assertSee('Artist since Mar 2026')
            ->assertSee('data-test="artist-cover"', false)
            ->assertSee('data-test="artist-photo-zoom"', false)
            ->assertSee('data-test="share-instagram"', false)
            ->assertSee('Share on Instagram')
            ->assertDontSee('Share on WhatsApp');
    }

    public function test_the_public_page_frames_the_photo_and_cover_as_the_artist_set_them(): void
    {
        $artist = $this->artistWithProfile([
            'cover_image_path' => 'artist-covers/cover.jpg',
            'cover_framing' => ['x' => 30, 'y' => 70, 'zoom' => 1.5],
        ]);
        $artist->forceFill(['profile_photo_path' => 'profile-photos/sara.jpg', 'profile_photo_framing' => ['x' => 20, 'y' => 40, 'zoom' => 2]])->save();

        $this->get('/artists/sara-adel')
            ->assertOk()
            ->assertSee('object-position: 30% 70%; transform-origin: 30% 70%; transform: scale(1.5);', false)
            ->assertSee('object-position: 20% 40%; transform-origin: 20% 40%; transform: scale(2);', false);
    }

    public function test_the_account_profile_saves_the_photo_framing_within_limits(): void
    {
        $artist = $this->artistWithProfile();

        $this->actingAs($artist)->patch(route('profile.update'), [
            'name' => $artist->name,
            'email' => $artist->email,
            'photo' => UploadedFile::fake()->image('me.jpg', 600, 600),
            'photo_framing' => ['x' => '25.5', 'y' => '60', 'zoom' => '2.25'],
        ])->assertSessionHasNoErrors();

        $this->assertEquals(['x' => 25.5, 'y' => 60, 'zoom' => 2.25], $artist->fresh()->profile_photo_framing);

        $this->actingAs($artist)->patch(route('profile.update'), [
            'name' => $artist->name,
            'email' => $artist->email,
            'photo_framing' => ['x' => '150', 'y' => '-5', 'zoom' => '9'],
        ])->assertSessionHasErrors(['photo_framing.x', 'photo_framing.y', 'photo_framing.zoom']);

        $this->assertEquals(['x' => 25.5, 'y' => 60, 'zoom' => 2.25], $artist->fresh()->profile_photo_framing);
    }

    public function test_the_cover_framing_is_saved_with_the_cover_and_cleared_without_one(): void
    {
        $artist = $this->artistWithProfile();

        Livewire::actingAs($artist)
            ->test(PublicProfile::class)
            ->set('cover', UploadedFile::fake()->image('cover.jpg', 1600, 400))
            ->set('cover_framing', ['x' => 10, 'y' => 90, 'zoom' => 1.2])
            ->call('save')
            ->assertHasNoErrors()
            ->set('cover_framing', ['x' => 10, 'y' => 90, 'zoom' => 5])
            ->call('save')
            ->assertHasErrors('cover_framing.zoom');

        $this->assertEquals(['x' => 10, 'y' => 90, 'zoom' => 1.2], $artist->artistProfile()->first()->cover_framing);

        Livewire::actingAs($artist)
            ->test(PublicProfile::class)
            ->set('remove_cover', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($artist->artistProfile()->first()->cover_framing);
    }

    public function test_an_artist_replaces_and_frames_their_photo_from_the_studio_profile(): void
    {
        $artist = $this->artistWithProfile();
        $artist->forceFill(['profile_photo_path' => 'profile-photos/old.jpg'])->save();
        Storage::disk(User::profilePhotoDisk())->put('profile-photos/old.jpg', 'old');

        Livewire::actingAs($artist)
            ->test(PublicProfile::class)
            ->set('photo', UploadedFile::fake()->image('me.jpg', 600, 600))
            ->set('photo_framing', ['x' => 35, 'y' => 45, 'zoom' => 1.8])
            ->call('save')
            ->assertHasNoErrors();

        $artist->refresh();
        $this->assertNotSame('profile-photos/old.jpg', $artist->profile_photo_path);
        Storage::disk(User::profilePhotoDisk())->assertExists($artist->profile_photo_path);
        Storage::disk(User::profilePhotoDisk())->assertMissing('profile-photos/old.jpg');
        $this->assertEquals(['x' => 35, 'y' => 45, 'zoom' => 1.8], $artist->profile_photo_framing);
    }

    public function test_the_studio_profile_rejects_a_non_image_photo_and_bad_framing(): void
    {
        $artist = $this->artistWithProfile();
        $artist->forceFill(['profile_photo_path' => 'profile-photos/sara.jpg'])->save();

        Livewire::actingAs($artist)
            ->test(PublicProfile::class)
            ->set('photo', UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'))
            ->set('photo_framing', ['x' => 50, 'y' => 50, 'zoom' => 4])
            ->call('save')
            ->assertHasErrors(['photo', 'photo_framing.zoom']);

        $this->assertSame('profile-photos/sara.jpg', $artist->fresh()->profile_photo_path);
    }

    public function test_the_upload_forms_offer_the_framing_editor(): void
    {
        $artist = $this->artistWithProfile(['cover_image_path' => 'artist-covers/cover.jpg']);
        $artist->forceFill(['profile_photo_path' => 'profile-photos/sara.jpg'])->save();

        $this->actingAs($artist)->get(route('profile.edit'))->assertOk()
            ->assertSee('data-test="image-framer"', false)
            ->assertSee('name="photo_framing[zoom]"', false);
        $this->actingAs($artist)->get(route('artist.profile'))->assertOk()
            ->assertSee('Cover position')
            ->assertSee('Profile picture position');
    }

    public function test_an_old_id_link_redirects_to_the_handle(): void
    {
        $artist = $this->artistWithProfile();

        $this->get('/artists/'.$artist->id)->assertMovedPermanently()->assertRedirect(url('/artists/sara-adel'));
    }

    public function test_an_artist_without_a_profile_is_still_reachable_by_id(): void
    {
        $artist = User::factory()->create(['role' => 'artist']);

        $this->get('/artists/'.$artist->id)->assertOk();
        $this->assertSame(url('/artists/'.$artist->id), $artist->publicProfileUrl());
    }

    public function test_unknown_handles_and_non_artists_are_not_found(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        ArtistProfile::factory()->for($customer)->create(['handle' => 'former-artist']);

        $this->get('/artists/nobody-here')->assertNotFound();
        $this->get('/artists/former-artist')->assertNotFound();
        $this->get('/artists/'.$customer->id)->assertNotFound();
    }

    public function test_an_artist_edits_their_profile(): void
    {
        $artist = $this->artistWithProfile(['cover_image_path' => 'artist-covers/old.jpg']);
        Storage::disk(User::profilePhotoDisk())->put('artist-covers/old.jpg', 'old');

        Livewire::actingAs($artist)
            ->test(PublicProfile::class)
            ->set('handle', 'Sara-Draws')
            ->set('location', 'Cairo')
            ->set('bio', 'New bio.')
            ->set('portfolio_links', [['platform' => 'Instagram', 'url' => 'https://instagram.com/sara'], ['platform' => '', 'url' => '']])
            ->set('cover', UploadedFile::fake()->image('cover.jpg', 1600, 400))
            ->call('save')
            ->assertHasNoErrors();

        $profile = $artist->artistProfile()->first();
        $this->assertSame('sara-draws', $profile->handle);
        $this->assertSame('Cairo', $profile->location);
        $this->assertSame('New bio.', $profile->bio);
        $this->assertSame([['platform' => 'Instagram', 'url' => 'https://instagram.com/sara']], $profile->portfolio_links);
        Storage::disk(User::profilePhotoDisk())->assertMissing('artist-covers/old.jpg');
        Storage::disk(User::profilePhotoDisk())->assertExists($profile->cover_image_path);
    }

    public function test_links_must_be_web_addresses_and_at_most_ten(): void
    {
        $artist = $this->artistWithProfile();

        Livewire::actingAs($artist)
            ->test(PublicProfile::class)
            ->set('portfolio_links', [['platform' => 'Evil', 'url' => 'javascript:alert(1)']])
            ->call('save')
            ->assertHasErrors('portfolio_links.0.url');

        Livewire::actingAs($artist)
            ->test(PublicProfile::class)
            ->set('portfolio_links', array_fill(0, 11, ['platform' => 'Site', 'url' => 'https://example.com']))
            ->call('save')
            ->assertHasErrors('portfolio_links');
    }

    public function test_handles_must_be_free_well_formed_and_start_with_a_letter(): void
    {
        User::factory()->create(['role' => 'artist'])->artistProfile()->create(['handle' => 'taken']);
        $artist = $this->artistWithProfile();

        foreach (['taken', '12345', 'ab', 'has space'] as $handle) {
            Livewire::actingAs($artist)
                ->test(PublicProfile::class)
                ->set('handle', $handle)
                ->call('save')
                ->assertHasErrors('handle');
        }

        $this->assertSame('sara-adel', $artist->artistProfile()->value('handle'));
    }

    public function test_customers_cannot_open_or_save_the_profile_editor(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get(route('artist.profile'))->assertForbidden();
        Livewire::actingAs($customer)->test(PublicProfile::class)->assertForbidden();
    }

    public function test_artists_get_a_public_profile_link_in_their_menus(): void
    {
        $artist = $this->artistWithProfile();
        $artist->forceFill(['profile_photo_path' => 'profile-photos/sara.jpg'])->save();

        $this->actingAs($artist)->get(route('shop.index'))->assertOk()
            ->assertSee('href="'.url('/artists/sara-adel').'"', false)
            ->assertSee('My public profile');
        $this->actingAs($artist)->get(route('artist.profile'))->assertOk()
            ->assertSee('data-test="menu-public-profile"', false);

        $this->actingAs(User::factory()->create(['role' => 'customer']))->get(route('shop.index'))
            ->assertOk()->assertDontSee('My public profile');
    }
}
