@php
    $apiKey = config('services.geoapify.key');
    $statePath = $getStatePath();
@endphp

<div
    wire:ignore
    x-data="{
        init() {
            const key = @js($apiKey);
            const inputId = 'geoapify-location-' + @js($statePath);
            if (!key) {
                return;
            }
            // Load CSS once
            if (!document.getElementById('geoapify-ac-css')) {
                const link = document.createElement('link');
                link.id = 'geoapify-ac-css';
                link.rel = 'stylesheet';
                link.href = 'https://unpkg.com/@geoapify/geocoder-autocomplete@^2/styles/minimal.css';
                document.head.appendChild(link);
            }
            const boot = () => {
                const container = this.$refs.ac;
                if (!container || container.dataset.ready) return;
                container.dataset.ready = '1';
                const autocomplete = new window.autocomplete.GeocoderAutocomplete(container, key, {
                    placeholder: 'Start typing an address...',
                });
                const current = $wire.get(@js($statePath));
                if (current) {
                    autocomplete.setValue(current);
                }
                autocomplete.on('select', (location) => {
                    const formatted = location?.properties?.formatted ?? '';
                    $wire.set(@js($statePath), formatted);
                });
                autocomplete.on('input', (value) => {
                    $wire.set(@js($statePath), value);
                });
            };
            if (window.autocomplete?.GeocoderAutocomplete) {
                boot();
            } else {
                const script = document.createElement('script');
                script.src = 'https://unpkg.com/@geoapify/geocoder-autocomplete@^2/dist/index.min.js';
                script.onload = boot;
                document.head.appendChild(script);
            }
        }
    }"
    x-init="init()"
>
    @if (blank($apiKey))
        <x-filament::input.wrapper>
            <x-filament::input
                type="text"
                x-on:input.debounce.300ms="$wire.set(@js($statePath), $event.target.value)"
                value="{{ $getState() }}"
                maxlength="255"
                placeholder="Location / address"
            />
        </x-filament::input.wrapper>
        <p class="fi-fo-field-wrp-helper-text text-sm text-gray-500">Set GEOAPIFY_API_KEY for address suggestions.</p>
    @else
        <div x-ref="ac" class="geoapify-autocomplete-container min-h-9"></div>
        <p class="fi-fo-field-wrp-helper-text text-sm text-gray-500 mt-1">Start typing an address.</p>
    @endif
</div>
