<x-mail::message>
# {{ $title }}

Hello **{{ $recipientName }}**,

{{ $message }}

<x-mail::panel>
**From:** {{ $fromTier }}

**To:** {{ $toTier }}
</x-mail::panel>

<x-mail::button :url="$actionUrl">
{{ $actionLabel ?? 'View upgrades' }}
</x-mail::button>

Thanks,<br>
{{ \App\Support\SiteBranding::name() }}
</x-mail::message>
