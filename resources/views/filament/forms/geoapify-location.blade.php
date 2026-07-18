<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    @php
        $apiKey = config('services.geoapify.key');
        $statePath = $getStatePath();
    @endphp

    <div
        wire:ignore
        x-data="{
            init() {
                const key = @js($apiKey);
                if (!key) {
                    return;
                }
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
                        $wire.set(@js($statePath), formatted, false);
                    });
                    autocomplete.on('input', (value) => {
                        $wire.set(@js($statePath), value, false);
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
                    x-on:input.debounce.300ms="$wire.set(@js($statePath), $event.target.value, false)"
                    value="{{ $getState() }}"
                    maxlength="255"
                    placeholder="Location / address"
                />
            </x-filament::input.wrapper>
            <p class="fi-fo-field-wrp-helper-text text-sm text-gray-500">Set GEOAPIFY_API_KEY for address suggestions.</p>
        @else
            <x-filament::input.wrapper>
                <div x-ref="ac" class="geoapify-autocomplete-container min-h-9 w-full"></div>
            </x-filament::input.wrapper>
        @endif
    </div>

    @once
        <style>
            .geoapify-autocomplete-container {
                position: relative;
            }

            .geoapify-autocomplete-container .geoapify-autocomplete-input {
                width: 100%;
                height: 100%;
                min-height: 2.25rem;
                padding: 0.375rem 0.75rem;
                border: none;
                outline: none;
                background: transparent;
                color: inherit;
                font-size: 0.875rem;
            }

            .geoapify-autocomplete-container .geoapify-autocomplete-items {
                z-index: 40;
                margin-top: 0.25rem;
                border-radius: 0.5rem;
                overflow: hidden;
                background-color: #fff;
                color: #111827;
                border: 1px solid #e5e7eb;
                box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            }

            .geoapify-autocomplete-container .geoapify-autocomplete-item {
                color: inherit;
            }

            .geoapify-autocomplete-container .geoapify-autocomplete-items .active,
            .geoapify-autocomplete-container .geoapify-autocomplete-item:hover {
                background-color: #f3f4f6;
            }

            .dark .geoapify-autocomplete-container .geoapify-autocomplete-items {
                background-color: #18181b;
                color: #fafafa;
                border-color: rgb(255 255 255 / 0.1);
            }

            .dark .geoapify-autocomplete-container .geoapify-autocomplete-items .active,
            .dark .geoapify-autocomplete-container .geoapify-autocomplete-item:hover {
                background-color: rgb(255 255 255 / 0.08);
            }

            .dark .geoapify-autocomplete-container .geoapify-autocomplete-item .icon {
                color: #a1a1aa;
            }

            .dark .geoapify-autocomplete-container .geoapify-autocomplete-item .secondary-part {
                color: #a1a1aa;
            }
        </style>
    @endonce
</x-dynamic-component>
