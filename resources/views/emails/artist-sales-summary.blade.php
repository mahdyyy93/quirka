<x-mail::message>
# You made {{ $salesCount }} {{ $salesCount === 1 ? 'sale' : 'sales' }} today

Hi {{ $artist->name }},

Here's what sold since your last update.

<x-mail::table>
| Design | Qty | Ships to | You earn |
|:-------|:---:|:---------|---------:|
@foreach ($lines as $line)
| {{ $line['title'] }}@if ($line['variant']) ({{ $line['variant'] }})@endif | {{ $line['quantity'] }} | {{ $line['city'] ?? '—' }} | {{ number_format($line['earnings'], 2) }} EGP |
@endforeach
</x-mail::table>

**Total: {{ number_format($totalEarnings, 2) }} EGP.** Earnings are added to your wallet when each order is delivered, then paid out after a {{ $holdingDays }}-day hold.

@if ($referredCount > 0)
{{ $referredCount }} {{ $referredCount === 1 ? 'order' : 'orders' }} came through your referral link — nice work.
@endif

Keep sharing your link:

{{ $referralLink }}

<x-mail::button :url="$walletUrl">
See your wallet
</x-mail::button>
</x-mail::message>
