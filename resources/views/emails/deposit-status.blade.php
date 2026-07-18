<x-mail::message>
# {{ $title }}

Hello **{{ $recipientName }}**,

{{ $message }}

<x-mail::panel>
**Amount:** ${{ $amount }}

**Method:** {{ $method }}

**Reference:** {{ $reference }}
</x-mail::panel>

<x-mail::button :url="$actionUrl">
View deposit history
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
