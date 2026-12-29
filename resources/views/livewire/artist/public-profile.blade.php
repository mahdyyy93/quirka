<div class="max-w-3xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-6">
    <div class="bg-white shadow rounded-lg p-6">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-6">
            <div>
                <h2 class="text-xl font-bold text-gray-900">My public profile</h2>
                <p class="text-sm text-gray-600 mt-1">This is the page buyers see and the one you share. Your name and email are edited on <a href="{{ route('profile.edit') }}" class="underline">your account profile</a>.</p>
            </div>
            <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50" data-test="view-public-profile">View public profile &nearr;</a>
        </div>

        @if (session()->has('message'))
            <div class="mb-4 p-4 text-sm text-green-700 bg-green-100 rounded-lg">{{ session('message') }}</div>
        @endif

        <form wire:submit="save" class="space-y-6">
            <div>
                <label for="photo" class="block text-sm font-medium text-gray-700">Profile picture</label>
                <p class="text-xs text-gray-500">A clear photo of you or your logo. JPG, PNG or WEBP, up to 2 MB.</p>
                <input id="photo" type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm text-gray-700">
                @error('photo') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                <x-image-framer input="photo" model="photo_framing" shape="circle" label="Profile picture position"
                    :src="auth()->user()->profilePhotoUrl()" :framing="auth()->user()->profile_photo_framing" />
                @error('photo_framing.*') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="handle" class="block text-sm font-medium text-gray-700">Profile address</label>
                <div class="mt-1 flex rounded-md shadow-sm">
                    <span class="inline-flex items-center rounded-l-md border border-r-0 border-gray-300 bg-gray-50 px-3 text-xs text-gray-500 max-w-[55%] truncate">{{ $addressPrefix }}</span>
                    <input id="handle" type="text" wire:model.live.debounce.300ms="handle" maxlength="30" autocomplete="off"
                        class="block w-full min-w-0 rounded-none rounded-r-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm lowercase">
                </div>
                <p class="mt-1 text-xs text-gray-500">Lowercase letters, numbers and dashes. Old links to your page keep working.</p>
                @error('handle') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="location" class="block text-sm font-medium text-gray-700">Location <span class="text-gray-400 font-normal">(optional)</span></label>
                <input id="location" type="text" wire:model="location" maxlength="80" placeholder="Cairo, Egypt"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                @error('location') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="bio" class="block text-sm font-medium text-gray-700">Bio</label>
                <textarea id="bio" wire:model="bio" rows="4" maxlength="600" placeholder="Who you are, what you make and what inspires you."
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"></textarea>
                <p class="mt-1 text-xs text-gray-500">Up to 600 characters.</p>
                @error('bio') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div>
                <span class="block text-sm font-medium text-gray-700">Portfolio and social links</span>
                <p class="text-xs text-gray-500">Instagram, Behance, your website… shown on your profile.</p>
                <div class="mt-2 space-y-2">
                    @foreach ($portfolio_links as $index => $link)
                        <div class="flex flex-wrap sm:flex-nowrap items-start gap-2" wire:key="link-{{ $index }}">
                            <div class="w-full sm:w-40">
                                <input type="text" wire:model="portfolio_links.{{ $index }}.platform" maxlength="60" placeholder="Instagram" aria-label="Platform"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                @error("portfolio_links.$index.platform") <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </div>
                            <div class="flex-1 min-w-0">
                                <input type="url" wire:model="portfolio_links.{{ $index }}.url" maxlength="500" placeholder="https://" aria-label="Link"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                @error("portfolio_links.$index.url") <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </div>
                            <button type="button" wire:click="removeLink({{ $index }})" class="px-2 py-2 text-sm text-gray-500 hover:text-red-600" aria-label="Remove link">&times;</button>
                        </div>
                    @endforeach
                </div>
                @error('portfolio_links') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                @if (count($portfolio_links) < \App\Models\ArtistProfile::MAX_PORTFOLIO_LINKS)
                    <button type="button" wire:click="addLink" class="mt-2 text-sm font-medium text-indigo-600 hover:text-indigo-800">+ Add a link</button>
                @endif
            </div>

            <div>
                <label for="cover" class="block text-sm font-medium text-gray-700">Cover image <span class="text-gray-400 font-normal">(optional)</span></label>
                <p class="text-xs text-gray-500">A wide banner at the top of your page. About 1600 × 400 px works best. JPG, PNG or WEBP, up to 4 MB.</p>
                <input id="cover" type="file" wire:model="cover" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm text-gray-700">
                <x-image-framer input="cover" model="cover_framing" shape="wide" label="Cover position"
                    :src="$profile?->coverImageUrl()" :framing="$profile?->cover_framing" />
                @error('cover') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                @if ($profile?->cover_image_path && ! $cover)
                    <label class="mt-2 inline-flex items-center gap-2 text-sm text-gray-600">
                        <input type="checkbox" wire:model.live="remove_cover" class="rounded border-gray-300"> Remove cover image
                    </label>
                @endif
            </div>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500" wire:loading.attr="disabled">Save profile</button>
            </div>
        </form>
    </div>
</div>
