<x-mail::message>
# @if ($alertType === 'deposit_submitted')
New deposit awaiting review
@else
New upgrade request awaiting review
@endif

A member action needs admin attention on **{{ $siteName }}**.

<x-mail::panel>
**Member:** {{ $memberName }}

**Email:** {{ $memberEmail }}

@if ($alertType === 'deposit_submitted' && $deposit)
**Amount:** ${{ number_format((float) $deposit->amount, 2) }}

**Method:** {{ $deposit->method->value }}

**Reference:** {{ $deposit->reference }}
@endif

@if ($alertType === 'upgrade_requested' && $upgradeRequest)
**From tier:** {{ $upgradeRequest->from_tier }}

**To tier:** {{ $upgradeRequest->to_tier }}
@endif
</x-mail::panel>

<x-mail::button :url="$actionUrl">
Open admin panel
</x-mail::button>

Thanks,<br>
{{ $siteName }}
</x-mail::message>
