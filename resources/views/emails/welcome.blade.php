<x-mail::message>
# Welcome to {{ $siteName }}

Hello **{{ $recipientName }}**,

Your member account is ready. You can sign in anytime to view your dashboard, submit deposits, and track upgrade requests.

<x-mail::button :url="$actionUrl">
Go to dashboard
</x-mail::button>

If you did not create this account, please contact support.

Thanks,<br>
{{ $siteName }}
</x-mail::message>
