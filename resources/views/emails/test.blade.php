<x-mail::message>
# Test Email

Hello **{{ $recipientName }}**,

This is a sample message using Laravel's default markdown mail design. Use this preview to check layout, typography, and button styling before sending real emails.

<x-mail::panel>
**Sent at:** {{ $sentAt }}

**App URL:** {{ config('app.url') }}
</x-mail::panel>

<x-mail::button :url="$actionUrl">
Open Admin Panel
</x-mail::button>

If you did not expect this email, you can safely ignore it.

Thanks,<br>
{{ \App\Support\SiteBranding::name() }}
</x-mail::message>
