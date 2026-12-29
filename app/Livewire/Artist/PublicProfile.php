<?php

namespace App\Livewire\Artist;

use App\Models\ArtistProfile;
use App\Models\User;
use App\Services\Artists\ArtistProfiles;
use App\Support\ImageFraming;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The artist edits their public page: address (handle), location, bio, portfolio links and cover image.
 * Name and profile picture are edited on the account profile page.
 */
#[Layout('layouts.back-office')]
class PublicProfile extends Component
{
    use WithFileUploads;

    public string $handle = '';

    public string $location = '';

    public string $bio = '';

    /** @var array<int, array<string, mixed>> */
    public array $portfolio_links = [];

    /** @var TemporaryUploadedFile|null */
    public $cover = null;

    public bool $remove_cover = false;

    /** @var array<string, mixed> */
    public array $cover_framing = [];

    /** @var TemporaryUploadedFile|null */
    public $photo = null;

    /** @var array<string, mixed> */
    public array $photo_framing = [];

    public function mount(ArtistProfiles $profiles): void
    {
        $this->authorize('artist.profile');

        $profile = $profiles->ensureFor($this->artist());

        $this->handle = $profile->handle;
        $this->location = (string) $profile->location;
        $this->bio = (string) $profile->bio;
        $this->portfolio_links = $profile->links();
        $this->cover_framing = ImageFraming::normalize($profile->cover_framing);
        $this->photo_framing = ImageFraming::normalize($this->artist()->profile_photo_framing);
    }

    public function addLink(): void
    {
        if (count($this->portfolio_links) < ArtistProfile::MAX_PORTFOLIO_LINKS) {
            $this->portfolio_links[] = ['platform' => '', 'url' => ''];
        }
    }

    public function removeLink(int $index): void
    {
        unset($this->portfolio_links[$index]);
        $this->portfolio_links = array_values($this->portfolio_links);
    }

    public function save(ArtistProfiles $profiles): void
    {
        $this->authorize('artist.profile');

        $profile = $profiles->ensureFor($this->artist());

        $this->handle = strtolower(trim($this->handle));
        $this->portfolio_links = array_values(array_filter(
            array_map(fn ($link) => ['platform' => trim((string) ($link['platform'] ?? '')), 'url' => trim((string) ($link['url'] ?? ''))], $this->portfolio_links),
            fn (array $link) => $link['platform'] !== '' || $link['url'] !== '',
        ));

        $this->validate([
            'handle' => [
                'required', 'string', 'min:3', 'max:'.ArtistProfiles::HANDLE_MAX, 'regex:/^[a-z][a-z0-9-]*$/',
                Rule::unique('artist_profiles', 'handle')->ignore($profile->id),
            ],
            'location' => ['nullable', 'string', 'max:80'],
            'bio' => ['nullable', 'string', 'max:600'],
            'portfolio_links' => ['array', 'max:'.ArtistProfile::MAX_PORTFOLIO_LINKS],
            'portfolio_links.*.platform' => ['required', 'string', 'min:2', 'max:60'],
            'portfolio_links.*.url' => ['required', 'string', 'max:500', 'url:http,https'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            ...ImageFraming::rules('cover_framing'),
            'photo' => [$this->artist()->hasProfilePhoto() ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ...ImageFraming::rules('photo_framing'),
        ], [
            'handle.regex' => 'Use lowercase letters, numbers and dashes, starting with a letter.',
            'handle.unique' => 'That address is taken. Try another.',
            'portfolio_links.max' => 'You can add up to '.ArtistProfile::MAX_PORTFOLIO_LINKS.' links.',
            'portfolio_links.*.platform.required' => 'Name the platform, e.g. Instagram or Behance.',
            'portfolio_links.*.url.required' => 'Enter the link.',
            'portfolio_links.*.url.url' => 'Enter a full link starting with https://',
            'photo.required' => 'Artists need a profile picture.',
        ]);

        $disk = Storage::disk(User::profilePhotoDisk());
        $coverPath = $profile->cover_image_path;

        if ($this->cover) {
            $coverPath = $this->cover->store('artist-covers', User::profilePhotoDisk());
        } elseif ($this->remove_cover) {
            $coverPath = null;
        }

        if ($profile->cover_image_path && $coverPath !== $profile->cover_image_path) {
            $disk->delete($profile->cover_image_path);
        }

        $profile->update([
            'handle' => $this->handle,
            'location' => $this->location !== '' ? trim($this->location) : null,
            'bio' => $this->bio !== '' ? trim($this->bio) : null,
            'portfolio_links' => $this->portfolio_links,
            'cover_image_path' => $coverPath,
            'cover_framing' => $coverPath ? ImageFraming::normalize($this->cover_framing) : null,
        ]);

        $this->savePhoto($disk);

        $this->reset('cover', 'remove_cover', 'photo');

        session()->flash('message', 'Your public profile is saved.');
    }

    public function render(): View
    {
        $profile = $this->artist()->artistProfile;

        return view('livewire.artist.public-profile', [
            'profile' => $profile,
            'publicUrl' => $this->artist()->publicProfileUrl(),
            'addressPrefix' => rtrim(url('/artists'), '/').'/',
        ]);
    }

    /**
     * Replace the profile picture when a new one was chosen (artists always keep one), and save its framing.
     */
    private function savePhoto(Filesystem $disk): void
    {
        $artist = $this->artist();

        if ($this->photo) {
            $previous = $artist->profile_photo_path;
            $path = $this->photo->store('profile-photos', User::profilePhotoDisk());

            if ($path === false) {
                throw ValidationException::withMessages(['photo' => 'The picture could not be saved. Please try again.']);
            }

            $artist->forceFill(['profile_photo_path' => $path]);

            if ($previous) {
                $disk->delete($previous);
            }
        }

        if ($artist->profile_photo_path) {
            $artist->forceFill(['profile_photo_framing' => ImageFraming::normalize($this->photo_framing)])->save();
        }
    }

    private function artist(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
