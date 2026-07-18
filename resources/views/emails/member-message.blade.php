<x-mail::message>
# Message from {{ config('app.name') }}

Hello **{{ $recipientName }}**,

{{ $body }}

<x-mail::button :url="$actionUrl">
Open notifications
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
