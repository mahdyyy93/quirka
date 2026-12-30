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

                @php
                    $formats = collect(\App\Services\Designs\DesignService::ALLOWED_MIMES)->map(fn ($mime) => strtoupper(\Illuminate\Support\Str::after($mime, '/')))->implode(', ');
                    $maxMb = (int) (\App\Services\Designs\DesignService::MAX_BYTES / 1024 / 1024);
                    $maxPx = number_format(\App\Services\Designs\DesignService::MAX_DIMENSION);
                @endphp
                <details class="mt-3 rounded-md border border-gray-200 bg-gray-50 p-3 text-xs text-gray-700" open data-test="upload-requirements">
                    <summary class="cursor-pointer font-medium text-gray-900">File and design requirements</summary>
                    <div class="mt-2 space-y-2">
                        <p><strong>Files:</strong> {{ $formats }}, up to {{ $maxMb }} MB and {{ $maxPx }} px on the longest side.</p>
                        <p><strong>For a sharp print:</strong> aim for 300 DPI at the print size, for example about 2480 × 3508 px for A4 or 3508 × 4961 px for A3. Use RGB colours, and a transparent PNG for apparel and other products without a background.</p>
                        <p><strong>Not allowed:</strong> work you don't own or have the rights to, copyrighted characters, brand logos or trademarks, and hateful or explicit content.</p>
                        <p>Every design is reviewed before it goes live. If one is rejected, you can fix it and submit it again.</p>
                    </div>
                </details>
            </div>

            <label class="flex items-start gap-2 text-sm text-gray-700">
                <input type="checkbox" wire:model="rights_attested" class="mt-1 rounded border-gray-300">
                <span>I confirm I own, or have the right to sell prints of, this artwork.</span>
            </label>
            @error('rights_attested') <span class="text-xs text-red-600">{{ $message }}</span> @enderror

            <button type="submit" class="px-4 py-2 bg-gray-900 text-white text-sm rounded-full" wire:loading.attr="disabled">Upload</button>
        </form>
    </div>
</div>
