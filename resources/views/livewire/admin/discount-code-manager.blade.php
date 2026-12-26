<div class="max-w-6xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-6">
    <div class="bg-white shadow rounded-lg p-6">
        <h2 class="text-xl font-bold text-gray-900 mb-2">Discount codes</h2>
        <p class="text-sm text-gray-600">
            Artist codes work only on that artist's designs and come out of the artist's profit. Platform codes work on
            every item and come out of Quirka's cut and fixed fee. Neither ever reduces print cost or shipping.
        </p>

        @if (session()->has('message'))
            <div class="mt-4 p-4 text-sm text-green-700 bg-green-100 rounded-lg">{{ session('message') }}</div>
        @endif

        @can('discount-codes.manage')
            <form wire:submit="create" class="mt-6 grid grid-cols-1 md:grid-cols-4 gap-4 items-start">
                <div>
                    <label for="code" class="block text-sm font-medium text-gray-700">Code</label>
                    <input id="code" type="text" wire:model="code" maxlength="32" placeholder="LAUNCH15"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm uppercase focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    @error('code') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="value" class="block text-sm font-medium text-gray-700">Discount</label>
                    <div class="mt-1 flex gap-2">
                        <input id="value" type="number" step="0.5" min="1" wire:model="value"
                            class="block w-24 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        <select id="type" wire:model.live="type"
                            class="block rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            <option value="percent">%</option>
                            <option value="fixed">EGP</option>
                        </select>
                    </div>
                    @error('value') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="max_discount" class="block text-sm font-medium text-gray-700">Max off per order (EGP) <span class="text-gray-400">(optional)</span></label>
                    <input id="max_discount" type="number" step="1" min="1" wire:model="max_discount"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    @error('max_discount') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="min_order_amount" class="block text-sm font-medium text-gray-700">Min order (EGP) <span class="text-gray-400">(optional)</span></label>
                    <input id="min_order_amount" type="number" step="1" min="0" wire:model="min_order_amount"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    @error('min_order_amount') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="starts_at" class="block text-sm font-medium text-gray-700">Starts <span class="text-gray-400">(optional)</span></label>
                    <input id="starts_at" type="date" wire:model="starts_at"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    @error('starts_at') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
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

                <div>
                    <label for="max_per_customer" class="block text-sm font-medium text-gray-700">Uses per customer</label>
                    <input id="max_per_customer" type="number" min="1" max="100" wire:model="max_per_customer"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    @error('max_per_customer') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div class="md:col-span-4">
                    <button type="submit" class="inline-flex items-center rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                        Create platform code
                    </button>
                </div>
            </form>
        @endcan
    </div>

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <div class="p-4 border-b border-gray-100 flex flex-wrap items-center gap-3">
            <div class="inline-flex rounded-md border border-gray-200 p-0.5 text-sm" role="group" aria-label="Filter codes">
                @foreach (['all' => 'All', 'platform' => 'Platform codes', 'artist' => 'Artist codes'] as $value => $label)
                    <button type="button" wire:key="owner-{{ $value }}" wire:click="$set('owner', '{{ $value }}')"
                        aria-pressed="{{ $owner === $value ? 'true' : 'false' }}"
                        class="rounded px-3 py-1.5 font-medium {{ $owner === $value ? 'bg-gray-900 text-white' : 'text-gray-600 hover:bg-gray-50' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search codes"
                class="block w-full max-w-xs rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
        </div>
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-4 py-3">Code</th>
                    <th class="px-4 py-3">Paid for by</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Orders</th>
                    <th class="px-4 py-3 text-right">Sales</th>
                    <th class="px-4 py-3 text-right">Discount given</th>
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
                                @if ($discountCode->min_order_amount) · min EGP {{ number_format((float) $discountCode->min_order_amount, 2) }} @endif
                                @if ($discountCode->ends_at) · until {{ $discountCode->ends_at->toFormattedDateString() }} @endif
                                @if ($discountCode->max_redemptions) · {{ $discountCode->max_redemptions }} uses @endif
                            </div>
                        </td>
                        <td class="px-4 py-3">{{ $discountCode->artist ? $discountCode->artist->name : 'Quirka' }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded px-2 py-0.5 text-xs font-medium {{ $discountCode->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                                {{ $discountCode->is_active ? 'Active' : 'Off' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">{{ $stats['orders'] }}</td>
                        <td class="px-4 py-3 text-right">EGP {{ number_format($stats['sales'], 2) }}</td>
                        <td class="px-4 py-3 text-right">EGP {{ number_format($stats['discount'], 2) }}</td>
                        <td class="px-4 py-3 text-right">
                            @can('discount-codes.manage')
                                <button type="button" wire:click="toggle({{ $discountCode->id }})"
                                    class="text-xs font-medium {{ $discountCode->is_active ? 'text-red-600' : 'text-emerald-700' }} underline">
                                    {{ $discountCode->is_active ? 'Turn off' : 'Turn on' }}
                                </button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-gray-500">{{ $owner === 'all' && $search === '' ? 'No discount codes yet.' : 'No codes match this filter.' }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
