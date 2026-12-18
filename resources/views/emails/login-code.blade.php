<x-mail::message>
# Your sign-in code

Hi {{ $user->name }},

Use this code to sign in to Quirka. It expires in {{ \App\Services\Auth\OneTimeCodes::TTL_MINUTES }} minutes.

<x-mail::panel>
<div style="font-size: 28px; letter-spacing: 8px; font-weight: 700; text-align: center;">{{ $code }}</div>
</x-mail::panel>

If you didn't ask to sign in, you can ignore this email — nobody can sign in without this code.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
