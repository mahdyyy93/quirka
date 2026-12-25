<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'confirm_email' => strtoupper($user->email),
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertSoftDeleted($user);
    }

    public function test_the_account_email_must_be_typed_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'confirm_email' => 'someone-else@example.com',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'confirm_email')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_customer_can_update_profile_without_a_picture(): void
    {
        $user = User::factory()->customer()->create();

        $this->actingAs($user)
            ->patch('/profile', ['name' => 'No Photo', 'email' => $user->email])
            ->assertSessionHasNoErrors();

        $this->assertFalse($user->refresh()->hasProfilePhoto());
    }

    public function test_customer_can_upload_and_remove_a_profile_picture(): void
    {
        Storage::fake(User::profilePhotoDisk());
        $user = User::factory()->customer()->create();

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'photo' => UploadedFile::fake()->image('me.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $path = $user->refresh()->profile_photo_path;
        $this->assertNotNull($path);
        Storage::disk(User::profilePhotoDisk())->assertExists($path);

        $this->actingAs($user)
            ->patch('/profile', ['name' => $user->name, 'email' => $user->email, 'remove_photo' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertNull($user->refresh()->profile_photo_path);
        Storage::disk(User::profilePhotoDisk())->assertMissing($path);
    }

    public function test_artist_without_a_picture_must_upload_one(): void
    {
        $artist = User::factory()->artist()->create(['profile_photo_path' => null]);

        $this->actingAs($artist)
            ->patch('/profile', ['name' => $artist->name, 'email' => $artist->email])
            ->assertSessionHasErrors('photo');
    }

    public function test_artist_cannot_remove_their_picture(): void
    {
        $artist = User::factory()->artist()->create();

        $this->actingAs($artist)
            ->patch('/profile', ['name' => $artist->name, 'email' => $artist->email, 'remove_photo' => '1'])
            ->assertSessionHasErrors('remove_photo');

        $this->assertTrue($artist->refresh()->hasProfilePhoto());
    }

    public function test_artist_without_a_picture_is_sent_to_the_profile_page_from_artist_pages(): void
    {
        $artist = User::factory()->artist()->create(['profile_photo_path' => null]);

        $this->actingAs($artist)->get(route('designs.index'))->assertRedirect(route('profile.edit'));
        $this->actingAs($artist)->get(route('artist.wallet'))->assertRedirect(route('profile.edit'));
    }
}
