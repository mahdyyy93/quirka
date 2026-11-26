<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @php
                $user = auth()->user();
                $latestApp = $user->artistApplications()->first();
            @endphp

            @if(! $user->hasRole('admin'))
                <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg border border-gallery-border">
                    <div class="max-w-xl space-y-3">
                        <header>
                            <h3 class="text-lg font-medium text-gallery-charcoal">
                                {{ __('Become a Quirka Artist') }}
                            </h3>
                            <p class="mt-1 text-sm text-gallery-muted">
                                @if($user->isArtist())
                                    {{ __('Your account is approved as a Quirka Artist.') }}
                                @elseif($latestApp && $latestApp->isActive())
                                    {{ __('Your artist application is currently:') }}
                                    <span class="font-semibold text-gallery-charcoal">{{ $latestApp->status->label() }}</span>.
                                @elseif($latestApp && $latestApp->status === \App\Enums\ArtistApplicationStatus::REJECTED)
                                    {{ __('Your previous application was not approved. View curatorial feedback or submit a new application.') }}
                                @else
                                    {{ __('Apply to sell your original artwork as curated museum-grade prints on Quirka.') }}
                                @endif
                            </p>
                        </header>

                        <div>
                            <a href="{{ route('artist-applications.create') }}" class="inline-flex items-center px-4 py-2 rounded-md bg-gallery-accent hover:bg-gallery-accent-hover text-white text-xs uppercase tracking-wider font-semibold transition-colors">
                                @if($user->isArtist())
                                    {{ __('View Artist Status') }}
                                @elseif($latestApp && $latestApp->isActive())
                                    {{ __('View Application Status') }}
                                @else
                                    {{ __('Become an Artist') }}
                                @endif
                            </a>
                        </div>
                    </div>
                </div>
            @endif

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
