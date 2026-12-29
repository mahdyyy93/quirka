<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6" enctype="multipart/form-data">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="photo" :value="$user->isArtist() ? __('Profile picture (required for artists)') : __('Profile picture (optional)')" />

            @if (session('status') === 'profile-photo-required')
                <p class="mt-2 text-sm text-red-600">{{ __('Please upload a profile picture to continue using your artist workspace.') }}</p>
            @endif

            <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm text-gray-700" @required($user->isArtist() && ! $user->hasProfilePhoto()) />
            <x-input-error class="mt-2" :messages="$errors->get('photo')" />

            <x-image-framer input="photo" name="photo_framing" shape="circle" :label="__('Profile picture position')"
                :src="$user->profilePhotoUrl()" :framing="$user->profile_photo_framing" />
            <x-input-error class="mt-2" :messages="$errors->get('photo_framing.*')" />

            @if ($user->hasProfilePhoto() && ! $user->isArtist())
                <label class="mt-2 inline-flex items-center gap-2 text-sm text-gray-600">
                    <input type="checkbox" name="remove_photo" value="1" class="rounded border-gray-300">
                    {{ __('Remove my profile picture') }}
                </label>
            @endif
            <x-input-error class="mt-2" :messages="$errors->get('remove_photo')" />
        </div>

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            {{ __('Email me a code to confirm it.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
