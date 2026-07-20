<x-mail::message>
# Message from {{ \App\Support\SiteBranding::name() }}

Hello **{{ $recipientName }}**,

{{ $body }}

<x-mail::button :url="$actionUrl">
Open notifications
</x-mail::button>

Thanks,<br>
{{ \App\Support\SiteBranding::name() }}
</x-mail::message>
