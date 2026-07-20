<x-mail::message>
# {{ $title }}

Hello **{{ $recipientName }}**,

{{ $message }}

@if (filled($amount))
<x-mail::panel>
**Amount claimed:** ${{ $amount }}
</x-mail::panel>
@endif

<x-mail::button :url="$actionUrl">
{{ $actionLabel ?? 'View payment proofs' }}
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
