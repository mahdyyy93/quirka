<div class="max-w-2xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
    <div class="bg-white shadow rounded-lg p-6">
        <h2 class="text-xl font-bold text-gray-900 mb-2">Fulfillment payment</h2>
        <p class="text-sm text-gray-600 mb-6">
            Printlet is paid from your wallet, never at customer checkout. Choose when that happens automatically;
            otherwise use "Pay Printlet" on each order (or pay by card in the Printlet dashboard).
        </p>

        @if (session()->has('message'))
            <div class="mb-4 p-4 text-sm text-green-700 bg-green-100 rounded-lg">{{ session('message') }}</div>
        @endif

        <form wire:submit.prevent="save" class="space-y-4">
            <label class="flex items-start gap-3 text-sm text-gray-800">
                <x-production-mark class="mt-1.5" />
                <input type="checkbox" wire:model="autoCommitPrepaid" class="mt-1 rounded border-gray-300">
                <span><strong>Prepaid orders (Instapay):</strong> pay Printlet from the wallet as soon as the order is submitted.</span>
            </label>
            <label class="flex items-start gap-3 text-sm text-gray-800">
                <x-production-mark class="mt-1.5" />
                <input type="checkbox" wire:model="autoCommitCod" class="mt-1 rounded border-gray-300">
                <span><strong>Cash on delivery:</strong> pay Printlet from the wallet right after the order is verified. Unverified COD orders are never committed.</span>
            </label>
            <button type="submit" class="px-4 py-2 bg-gray-900 text-white text-sm rounded-full">Save</button>
        </form>
    </div>
</div>
