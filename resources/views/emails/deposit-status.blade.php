<x-mail::message>
# {{ $title }}

Hello **{{ $recipientName }}**,

{{ $message }}

@if ($hasPdfAttachment ?? false)
A PDF receipt is attached to this email for your records.
@endif

<x-mail::panel>
**Amount:** ${{ $amount }}

**Method:** {{ $method }}

**Reference:** {{ $reference }}
</x-mail::panel>

<x-mail::button :url="$actionUrl">
{{ $actionLabel ?? 'View deposit' }}
</x-mail::button>

Thanks,<br>
{{ \App\Support\SiteBranding::name() }}
</x-mail::message>
