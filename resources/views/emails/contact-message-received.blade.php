<x-mail::message>
# New contact message

{{-- One HTML block without line breaks, so nothing the customer typed is read as Markdown. --}}
<p><strong>Name:</strong> {{ $contactMessage->name }}<br> @if ($contactMessage->email)<strong>Email:</strong> {{ $contactMessage->email }}<br> @endif @if ($contactMessage->phone)<strong>WhatsApp:</strong> {{ $contactMessage->phone }}<br> @endif<strong>Prefers:</strong> {{ $contactMessage->preferred_channel->label() }}</p>

<p>{!! preg_replace('/\R/u', '<br> ', e($contactMessage->message)) !!}</p>

<x-mail::button :url="route('contact-messages.index')">
Open messages
</x-mail::button>
</x-mail::message>
