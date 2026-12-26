<div class="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-6">
    <div class="bg-white shadow rounded-lg p-6">
        <h2 class="text-xl font-bold text-gray-900 mb-2">My discount codes</h2>
        <p class="text-sm text-gray-600 mb-6">
            Give your followers a reason to buy now. A code works only on your designs, and the discount comes out of
            your profit on each sale. It never goes below zero: if a discount is bigger than your profit on an item,
            the customer gets your full profit off that item and no more.
        </p>

        @if (session()->has('message'))
            <div class="mb-4 p-4 text-sm text-green-700 bg-green-100 rounded-lg">{{ session('message') }}</div>
        @endif

        <form wire:submit="create" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-start">
            <div class="md:col-span-2">
                <label for="code" class="block text-sm font-medium text-gray-700">Code</label>
                <input id="code" type="text" wire:model="code" maxlength="32" placeholder="SARA10"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm uppercase focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                @error('code') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="type" class="block text-sm font-medium text-gray-700">Discount</label>
                <div class="mt-1 flex gap-2">
                    <input id="value" type="number" step="0.5" min="1" wire:model="value"
                        class="block w-20 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    <select id="type" wire:model.live="type"
                        class="block rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        <option value="percent">%</option>
                        <option value="fixed">EGP</option>
                    </select>
                </div>
                @error('value') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                @if ($type === 'percent')
                    <span class="text-xs text-gray-500 block">Up to {{ rtrim(rtrim(number_format($maxPercent, 2), '0'), '.') }}%.</span>
                @endif
            </div>

            <div>
                <label for="ends_at" class="block text-sm font-medium text-gray-700">Ends <span class="text-gray-400">(optional)</span></label>
                <input id="ends_at" type="date" wire:model="ends_at"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                @error('ends_at') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="max_redemptions" class="block text-sm font-medium text-gray-700">Max uses <span class="text-gray-400">(optional)</span></label>
                <input id="max_redemptions" type="number" min="1" wire:model="max_redemptions"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                @error('max_redemptions') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div class="md:col-span-5">
                <button type="submit" class="inline-flex items-center rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                    Create code
                </button>
            </div>
        </form>
    </div>

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-4 py-3">Code</th>
                    <th class="px-4 py-3">Share link</th>
                    <th class="px-4 py-3 text-right">Orders</th>
                    <th class="px-4 py-3 text-right">Sales</th>
                    <th class="px-4 py-3 text-right">You gave</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($codes as $discountCode)
                    @php $stats = $usage[$discountCode->id] ?? ['orders' => 0, 'sales' => 0, 'discount' => 0]; @endphp
                    <tr wire:key="code-{{ $discountCode->id }}">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-gray-900">{{ $discountCode->code }}</div>
                            <div class="text-xs text-gray-500">
                                {{ $discountCode->label() }}
                                @if ($discountCode->ends_at) · until {{ $discountCode->ends_at->toFormattedDateString() }} @endif
                                @if ($discountCode->max_redemptions) · {{ $discountCode->max_redemptions }} uses @endif
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <input type="text" readonly value="{{ $shopUrl }}?code={{ $discountCode->code }}"
                                class="w-full min-w-[14rem] rounded border-gray-200 bg-gray-50 text-xs text-gray-600">
                        </td>
                        <td class="px-4 py-3 text-right">{{ $stats['orders'] }}</td>
                        <td class="px-4 py-3 text-right">EGP {{ number_format($stats['sales'], 2) }}</td>
                        <td class="px-4 py-3 text-right">EGP {{ number_format($stats['discount'], 2) }}</td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" wire:click="toggle({{ $discountCode->id }})"
                                class="text-xs font-medium {{ $discountCode->is_active ? 'text-red-600' : 'text-emerald-700' }} underline">
                                {{ $discountCode->is_active ? 'Turn off' : 'Turn on' }}
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">No codes yet. Create one above and share its link.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
