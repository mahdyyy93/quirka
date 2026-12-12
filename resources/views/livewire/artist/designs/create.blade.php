<div class="max-w-2xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
    <div class="bg-white shadow rounded-lg p-6">
        <h2 class="text-xl font-bold text-gray-900 mb-2">Upload a design</h2>
        <p class="text-sm text-gray-600 mb-6">
            Upload your original artwork once (PNG, JPEG or WebP, up to 25 MB and 10000 × 10000 px).
            You then choose which products it is printed on.
        </p>

        <form wire:submit.prevent="save" class="space-y-5">
            <div>
                <label class="block text-sm font-medium text-gray-700">Title</label>
                <input type="text" wire:model="title" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                @error('title') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Description</label>
                <textarea wire:model="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm"></textarea>
                @error('description') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Artwork file</label>
                <input type="file" wire:model="file" accept="image/png,image/jpeg,image/webp" class="mt-1 block w-full text-sm">
                <div wire:loading wire:target="file" class="text-xs text-gray-500">Uploading…</div>
                @error('file') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <label class="flex items-start gap-2 text-sm text-gray-700">
                <input type="checkbox" wire:model="rights_attested" class="mt-1 rounded border-gray-300">
                <span>I confirm I own, or have the right to sell prints of, this artwork.</span>
            </label>
            @error('rights_attested') <span class="text-xs text-red-600">{{ $message }}</span> @enderror

            <button type="submit" class="px-4 py-2 bg-gray-900 text-white text-sm rounded-md" wire:loading.attr="disabled">Upload</button>
        </form>
    </div>
</div>
