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

### Share the moment
Post about your first sale and bring the next buyer in with your link — orders through it count towards your referral perks:

{{ $referralLink }}

<x-mail::button :url="$walletUrl">
See your wallet
</x-mail::button>

Thanks for selling with Quirka.
</x-mail::message>
