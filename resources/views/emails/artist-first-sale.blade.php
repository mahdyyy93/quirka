<x-mail::message>
# Your first sale on Quirka! 🎉

Hi {{ $artist->name }},

Someone just bought your work. This is a big moment, congratulations!

<x-mail::table>
| Design | Qty | Ships to | You earn |
|:-------|:---:|:---------|---------:|
@foreach ($lines as $line)
| {{ $line['title'] }}@if ($line['variant']) ({{ $line['variant'] }})@endif | {{ $line['quantity'] }} | {{ $line['city'] ?? '—' }} | {{ number_format($line['earnings'], 2) }} EGP |
@endforeach
</x-mail::table>

**You earn {{ number_format($totalEarnings, 2) }} EGP.** It's added to your wallet when the order is delivered, then paid out after a {{ $holdingDays }}-day hold.

@if ($artist->isFoundingArtist())
<x-mail::panel>
**Your free printed sample is on us.** As a Founding Artist, you get one of your designs printed for free now that you've made your first sale. We'll be in touch to choose the design and where to send it.
@php $sampleWhatsApp = \App\Support\WhatsAppContact::url("Hi Quirka, I'm a Founding Artist and just made my first sale. I'd like to choose my free printed sample."); @endphp
@if ($sampleWhatsApp)
Can't wait? [Message us on WhatsApp]({{ $sampleWhatsApp }}).
@endif
</x-mail::panel>

@endif
### Share the moment
Post about your first sale and bring the next buyer in with your link — orders through it count towards your referral perks:

{{ $referralLink }}

<x-mail::button :url="$walletUrl">
See your wallet
</x-mail::button>

Thanks for selling with Quirka.
</x-mail::message>
