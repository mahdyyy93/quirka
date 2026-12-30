<div class="max-w-6xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-6">
    <div class="bg-white shadow rounded-lg p-6">
        <h2 class="text-xl font-bold text-gray-900 mb-2">Messages</h2>
        <p class="text-sm text-gray-600">
            Sent from the Contact us page. Reply opens your email app or a WhatsApp chat, whichever the customer
            chose. Mark a message handled once you've answered it.
        </p>
    </div>

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <div class="p-4 border-b border-gray-100 flex flex-wrap items-center gap-3">
            <div class="inline-flex rounded-md border border-gray-200 p-0.5 text-sm" role="group" aria-label="Filter messages">
                @foreach (['open' => 'Open', 'handled' => 'Handled', 'all' => 'All'] as $value => $label)
                    <button type="button" wire:key="status-{{ $value }}" wire:click="$set('status', '{{ $value }}')"
                        aria-pressed="{{ $status === $value ? 'true' : 'false' }}"
                        class="rounded-full px-3 py-1.5 font-medium {{ $status === $value ? 'bg-gray-900 text-white' : 'text-gray-600 hover:bg-gray-50' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search name, email or phone" aria-label="Search messages"
                class="block w-full max-w-xs rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
        </div>

        <ul>
            @forelse ($messages as $contactMessage)
                <li wire:key="message-{{ $contactMessage->id }}" class="p-4 sm:p-6 space-y-3 border-b border-gray-100 last:border-b-0">
                    <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-2">
                        <div class="min-w-0 text-sm">
                            <p class="font-semibold text-gray-900 break-words">
                                {{ $contactMessage->name }}
                                <span class="ms-1 text-xs font-normal text-gray-500">{{ $contactMessage->user_id ? 'Signed in' : 'Guest' }}</span>
                            </p>
                            @if ($contactMessage->email)
                                <p class="text-gray-600 break-all">{{ $contactMessage->email }}</p>
                            @endif
                            @if ($contactMessage->phone)
                                <p class="text-gray-600" dir="ltr">{{ \App\Support\EgyptianPhone::display($contactMessage->phone) }}</p>
                            @endif
                        </div>
                        <div class="text-xs text-gray-500 sm:text-right">
                            <p>{{ $contactMessage->created_at?->format('j M Y, H:i') }}</p>
                            <p>Prefers {{ $contactMessage->preferred_channel->label() }}</p>
                        </div>
                    </div>

                    <p class="max-w-3xl whitespace-pre-line break-words text-sm leading-relaxed text-gray-900">{{ $contactMessage->message }}</p>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                        <a href="{{ $contactMessage->replyUrl() }}" target="_blank" rel="noopener noreferrer"
                            class="inline-flex items-center rounded-full bg-gray-900 px-4 py-2 font-semibold text-white hover:bg-gray-700">
                            Reply by {{ $contactMessage->preferred_channel->label() }}
                        </a>
                        @can('contact-messages.manage')
                            @if ($contactMessage->isHandled())
                                <button type="button" wire:click="reopen({{ $contactMessage->id }})" class="py-2 font-medium text-gray-600 underline">Reopen</button>
                            @else
                                <button type="button" wire:click="markHandled({{ $contactMessage->id }})" class="py-2 font-medium text-gray-900 underline">Mark handled</button>
                            @endif
                        @endcan
                        @if ($contactMessage->isHandled())
                            <span class="text-xs text-gray-500">
                                Handled{{ $contactMessage->handler ? ' by '.$contactMessage->handler->name : '' }}, {{ $contactMessage->handled_at->format('j M Y, H:i') }}
                            </span>
                        @endif
                    </div>
                </li>
            @empty
                <li class="px-4 py-8 text-center text-sm text-gray-500">
                    {{ $search !== '' ? 'No messages match your search.' : ($status === 'open' ? 'No open messages.' : 'No messages yet.') }}
                </li>
            @endforelse
        </ul>

        @if ($messages->hasPages())
            <div class="p-4 border-t border-gray-100">{{ $messages->links() }}</div>
        @endif
    </div>
</div>
