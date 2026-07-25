@props(['url'])
@php
    use App\Support\SiteBranding;

    $logoUrl = SiteBranding::logoAbsoluteUrl();
    $siteName = SiteBranding::name();
@endphp
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
@if ($logoUrl)
<img src="{{ $logoUrl }}" class="logo" alt="{{ $siteName }}" style="width: 160px; height: 20px; object-fit: contain; background: transparent;">
@else
<span style="font-size: 19px; font-weight: bold; color: #3d4852;">{{ $siteName }}</span>
@endif
</a>
</td>
</tr>
