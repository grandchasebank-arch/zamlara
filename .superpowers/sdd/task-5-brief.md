### Task 5: Geoapify config + Filament location autocomplete

**Files:**
- Modify: `config/services.php`
- Modify: `.env.example`
- Modify: local `.env` (do not commit) — set key from operator
- Create: `resources/views/filament/forms/geoapify-location.blade.php`
- Modify: `app/Filament/Resources/Members/Schemas/MemberForm.php`
- Modify: Filament panel provider if assets need registering (prefer CDN in Blade for admin)

**Interfaces:**
- `config('services.geoapify.key')` → `env('GEOAPIFY_API_KEY')`
- Filament Location uses ViewField + hidden/synced TextInput state `location`

- [ ] **Step 1: Add config + env example**

`config/services.php`:

```php
'geoapify' => [
    'key' => env('GEOAPIFY_API_KEY'),
],
```

`.env.example` (append):

```env
GEOAPIFY_API_KEY=
VITE_GEOAPIFY_API_KEY="${GEOAPIFY_API_KEY}"
```

Local `.env` (operator): set `GEOAPIFY_API_KEY` to the provided project key (never commit `.env`).

- [ ] **Step 2: Create Blade view for Filament**

`resources/views/filament/forms/geoapify-location.blade.php`:

```blade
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
```

Adjust CDN globals to match the package’s UMD export if different when testing in browser (`window.GeocoderAutocomplete` vs `window.autocomplete.GeocoderAutocomplete`). Prefer npm-built Filament asset if CDN export shape is awkward — fall back to:

```bash
npm install @geoapify/geocoder-autocomplete
```

and a small `resources/js/filament-geoapify.js` registered in `AdminPanelProvider` via `Vite::asset`.

- [ ] **Step 3: Wire MemberForm location**

Replace `TextInput::make('location')` with:

```php
use Filament\Forms\Components\ViewField;

ViewField::make('location')
    ->label('Location / address')
    ->view('filament.forms.geoapify-location')
    ->columnSpanFull(),
```

If ViewField does not dehydrate state correctly in this Filament version, use:

```php
TextInput::make('location')
    ->label('Location / address')
    ->maxLength(255)
    ->extraAttributes(['data-geoapify' => '1'])
    ->helperText('Start typing an address.')
    ->view('filament.forms.geoapify-location-input');
```

Smoke-test: open Member edit, type in location, pick a suggestion, Save, reload — value persists.

- [ ] **Step 4: Manual smoke (admin)**

1. Ensure `.env` has `GEOAPIFY_API_KEY`.
2. Open `/admin/members/{id}/edit`.
3. Confirm First/Last name fields.
4. Confirm location suggestions appear.
5. Save and reload.

- [ ] **Step 5: Commit**

```bash
git add config/services.php .env.example resources/views/filament/forms/geoapify-location.blade.php app/Filament/Resources/Members/Schemas/MemberForm.php
# plus any filament JS asset files if used
git commit -m "$(cat <<'EOF'
feat: Geoapify location autocomplete on admin member form

EOF
)"
```

---

