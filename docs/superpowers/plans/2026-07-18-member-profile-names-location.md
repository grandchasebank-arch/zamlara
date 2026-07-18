# Member Profile Names, Location & Avatar Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Split member names into first/last (keep `name` synced), add Geoapify address autocomplete on admin + portal, and replace portal Avatar URL with click-to-upload photo.

**Architecture:** Add `first_name`/`last_name` on `members` with a small `MemberName` helper and model `saving` sync for `name`. Portal uses a shared React `AddressAutocomplete` (`@geoapify/react-geocoder-autocomplete` wrapping `@geoapify/geocoder-autocomplete`). Filament mounts the same core library via a Blade/Alpine ViewField. Avatar uploads go to the `public` disk `avatars/` directory; public URL stored in `avatar_url`.

**Tech Stack:** Laravel 12, Filament, Inertia/React, Vite, `@geoapify/geocoder-autocomplete`, `@geoapify/react-geocoder-autocomplete`, PHPUnit.

## Global Constraints

- Spec: `docs/superpowers/specs/2026-07-18-member-profile-names-location-design.md`
- Keep `members.name` column; sync from first/last on every save.
- Do **not** change `users.name` schema or registration UI fields in this plan.
- Never hardcode the Geoapify API key in source; use `.env` / `VITE_GEOAPIFY_API_KEY`.
- Missing Geoapify key → plain text location input (no crash).
- Avatar: jpeg/png/webp, max 5 MB.
- TDD: failing test before production code for each behavioral task.
- Follow existing portal primitives under `resources/js/components/portal/`.

## File map

| File | Responsibility |
|------|----------------|
| `app/Support/MemberName.php` | Split/join full name |
| `database/migrations/2026_07_18_083000_add_first_last_name_to_members_table.php` | Schema + backfill |
| `app/Models/Member.php` | fillable, sync hook, `toApiArray` |
| `database/factories/MemberFactory.php` | first/last + name |
| `config/services.php` | `geoapify.key` |
| `.env.example` | `GEOAPIFY_API_KEY`, `VITE_GEOAPIFY_API_KEY` |
| `app/Http/Controllers/Auth/RegisteredUserController.php` | set first/last on create |
| `app/Http/Requests/Portal/UpdateProfileRequest.php` | first/last + avatar file rules |
| `app/Http/Requests/User/UpdateMemberProfileRequest.php` | API first/last rules |
| `app/Http/Controllers/Portal/ProfileController.php` | avatar store + fill |
| `app/Filament/Resources/Members/Schemas/MemberForm.php` | first/last + location view |
| `resources/views/filament/forms/geoapify-location.blade.php` | Filament Geoapify mount |
| `resources/js/components/portal/address-autocomplete.tsx` | Shared portal autocomplete |
| `resources/js/pages/portal/profile.tsx` | UI: names, location, avatar click |
| `resources/js/types/index.ts` | `MemberProfile` fields |
| `package.json` | Geoapify deps |
| Tests under `tests/Unit` and `tests/Feature/Portal` | Coverage |

---

### Task 1: MemberName helper + unit tests

**Files:**
- Create: `app/Support/MemberName.php`
- Create: `tests/Unit/MemberNameTest.php`

**Interfaces:**
- Produces: `MemberName::split(string $fullName): array{first_name: string, last_name: string}`
- Produces: `MemberName::join(string $firstName, string $lastName): string`

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Unit;

use App\Support\MemberName;
use PHPUnit\Framework\TestCase;

class MemberNameTest extends TestCase
{
    public function test_split_two_word_name(): void
    {
        $this->assertSame(
            ['first_name' => 'John', 'last_name' => 'Smith'],
            MemberName::split('John Smith'),
        );
    }

    public function test_split_single_word_name(): void
    {
        $this->assertSame(
            ['first_name' => 'Madonna', 'last_name' => ''],
            MemberName::split('Madonna'),
        );
    }

    public function test_split_collapses_whitespace_and_keeps_rest_as_last(): void
    {
        $this->assertSame(
            ['first_name' => 'Mary', 'last_name' => 'Jane Watson'],
            MemberName::split('  Mary   Jane Watson  '),
        );
    }

    public function test_join_trims_and_skips_empty_last(): void
    {
        $this->assertSame('John Smith', MemberName::join('John', 'Smith'));
        $this->assertSame('Madonna', MemberName::join('Madonna', ''));
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=MemberNameTest`

Expected: FAIL (class not found)

- [ ] **Step 3: Write minimal implementation**

```php
<?php

namespace App\Support;

class MemberName
{
    /**
     * @return array{first_name: string, last_name: string}
     */
    public static function split(string $fullName): array
    {
        $normalized = trim(preg_replace('/\s+/u', ' ', $fullName) ?? '');

        if ($normalized === '') {
            return ['first_name' => '', 'last_name' => ''];
        }

        $parts = explode(' ', $normalized, 2);

        return [
            'first_name' => $parts[0],
            'last_name' => $parts[1] ?? '',
        ];
    }

    public static function join(string $firstName, string $lastName): string
    {
        return trim($firstName.' '.$lastName);
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=MemberNameTest`

Expected: PASS (4 tests)

- [ ] **Step 5: Commit**

```bash
git add app/Support/MemberName.php tests/Unit/MemberNameTest.php
git commit -m "$(cat <<'EOF'
feat: add MemberName split/join helper

EOF
)"
```

---

### Task 2: Migration, model sync, factory

**Files:**
- Create: `database/migrations/2026_07_18_083000_add_first_last_name_to_members_table.php`
- Modify: `app/Models/Member.php`
- Modify: `database/factories/MemberFactory.php`
- Create: `tests/Feature/MemberNameSyncTest.php`

**Interfaces:**
- Consumes: `MemberName::split`, `MemberName::join`
- Produces: `members.first_name`, `members.last_name`; `Member` syncs `name` on save; `toApiArray()` includes `first_name`/`last_name`

- [ ] **Step 1: Write the failing feature test**

```php
<?php

namespace Tests\Feature;

use App\Models\Member;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberNameSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TierSeeder::class);
    }

    public function test_saving_first_and_last_name_syncs_name(): void
    {
        $member = Member::factory()->create([
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'name' => 'stale',
        ]);

        $member->update([
            'first_name' => 'Grace',
            'last_name' => 'Hopper',
        ]);

        $this->assertSame('Grace Hopper', $member->fresh()->name);
    }

    public function test_to_api_array_includes_first_and_last_name(): void
    {
        $member = Member::factory()->create([
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
        ]);

        $payload = $member->toApiArray();

        $this->assertSame('Ada', $payload['first_name']);
        $this->assertSame('Lovelace', $payload['last_name']);
        $this->assertSame('Ada Lovelace', $payload['name']);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=MemberNameSyncTest`

Expected: FAIL (unknown columns / missing keys)

- [ ] **Step 3: Create migration**

```php
<?php

use App\Support\MemberName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->string('first_name')->nullable()->after('name');
            $table->string('last_name')->nullable()->after('first_name');
        });

        DB::table('members')->orderBy('id')->each(function (object $row): void {
            $parts = MemberName::split((string) $row->name);

            DB::table('members')->where('id', $row->id)->update([
                'first_name' => $parts['first_name'] !== '' ? $parts['first_name'] : 'Member',
                'last_name' => $parts['last_name'],
                'name' => MemberName::join(
                    $parts['first_name'] !== '' ? $parts['first_name'] : 'Member',
                    $parts['last_name'],
                ),
            ]);
        });

        Schema::table('members', function (Blueprint $table) {
            $table->string('first_name')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn(['first_name', 'last_name']);
        });
    }
};
```

If `->change()` requires `doctrine/dbal` and it is missing, skip the change step and leave `first_name` nullable in DB while validating required in forms/models.

- [ ] **Step 4: Update Member model**

In `app/Models/Member.php`:

1. Add `'first_name', 'last_name'` to `$fillable`.
2. In `booted()` `saving` callback (extend existing), sync name:

```php
use App\Support\MemberName;

// inside saving:
if ($member->isDirty(['first_name', 'last_name']) || blank($member->name)) {
    $member->name = MemberName::join(
        (string) $member->first_name,
        (string) $member->last_name,
    );
}
```

Keep the existing tier/`display_level` logic in the same or a separate `saving` closure.

3. Update `toApiArray()`:

```php
'name' => $this->name,
'first_name' => $this->first_name,
'last_name' => $this->last_name,
```

- [ ] **Step 5: Update MemberFactory**

```php
'name' => fake()->name(),
// replace with:
$first = fake()->firstName();
$last = fake()->lastName();

return [
    // ...
    'first_name' => $first,
    'last_name' => $last,
    'name' => trim($first.' '.$last),
    // ...
];
```

Update `forUser()`:

```php
$parts = \App\Support\MemberName::split($user->name);

return [
    'user_id' => $user->id,
    'email' => $user->email,
    'first_name' => $parts['first_name'] !== '' ? $parts['first_name'] : 'Member',
    'last_name' => $parts['last_name'],
    'name' => \App\Support\MemberName::join(
        $parts['first_name'] !== '' ? $parts['first_name'] : 'Member',
        $parts['last_name'],
    ),
];
```

- [ ] **Step 6: Run migration + tests**

Run:

```bash
php artisan migrate
php artisan test --filter=MemberNameSyncTest
```

Expected: PASS

- [ ] **Step 7: Commit**

```bash
git add database/migrations/2026_07_18_083000_add_first_last_name_to_members_table.php app/Models/Member.php database/factories/MemberFactory.php tests/Feature/MemberNameSyncTest.php
git commit -m "$(cat <<'EOF'
feat: add member first_name and last_name with name sync

EOF
)"
```

---

### Task 3: Registration + Filament form fields + CRUD test

**Files:**
- Modify: `app/Http/Controllers/Auth/RegisteredUserController.php`
- Modify: `app/Filament/Resources/Members/Schemas/MemberForm.php`
- Modify: `app/Filament/Resources/Members/Pages/CreateMember.php` (if needed for defaults)
- Modify: `tests/Feature/Filament/FilamentCrudTest.php`
- Modify: any test helpers that `Member::query()->create([... 'name' => ...])` without first/last — add first/last via `MemberName::split`

**Interfaces:**
- Consumes: `MemberName::split` on registration
- Produces: Filament form fields `first_name`, `last_name` (no editable `name`)

- [ ] **Step 1: Update FilamentCrudTest to fail (use first/last)**

In `test_member_create_edit_delete_and_display_level_updates_on_tier_change`, change create fillForm:

```php
->fillForm([
    'user_id' => $linkedUser->id,
    'email' => 'member-user@example.com',
    'first_name' => 'Member',
    'last_name' => 'User',
    'tier' => 'Explorer',
    'status' => MemberStatus::Active,
    'clearance' => MemberClearance::Internal,
])
```

Add assertion after create:

```php
$this->assertSame('Member User', $member->name);
$this->assertSame('Member', $member->first_name);
$this->assertSame('User', $member->last_name);
```

- [ ] **Step 2: Run Filament CRUD test — expect fail**

Run: `php artisan test --filter=test_member_create_edit_delete`

Expected: FAIL (unknown form fields / validation)

- [ ] **Step 3: Update MemberForm**

Replace `TextInput::make('name')` with:

```php
TextInput::make('first_name')
    ->label('First name')
    ->required()
    ->maxLength(255),
TextInput::make('last_name')
    ->label('Last name')
    ->maxLength(255),
```

Leave Location as TextInput for now (Geoapify in Task 5). Keep Profile photo FileUpload as-is.

- [ ] **Step 4: Update registration Member::create**

```php
$parts = \App\Support\MemberName::split($request->name);

$member = Member::create([
    'user_id' => $user->id,
    'email' => $request->email,
    'first_name' => $parts['first_name'] !== '' ? $parts['first_name'] : 'Member',
    'last_name' => $parts['last_name'],
    'name' => \App\Support\MemberName::join(
        $parts['first_name'] !== '' ? $parts['first_name'] : 'Member',
        $parts['last_name'],
    ),
]);
```

- [ ] **Step 5: Fix any other Member::create in tests that omit first/last**

Search: `Member::query()->create` and `Member::create`. For each, either use factory or add first/last via `MemberName::split($name)`.

- [ ] **Step 6: Run tests**

Run:

```bash
php artisan test --filter="FilamentCrudTest|RegistrationTest|MemberNameSyncTest"
```

Expected: PASS

- [ ] **Step 7: Commit**

```bash
git add app/Filament/Resources/Members/Schemas/MemberForm.php app/Http/Controllers/Auth/RegisteredUserController.php tests/Feature/Filament/FilamentCrudTest.php
# plus any other test fixes
git commit -m "$(cat <<'EOF'
feat: use first and last name on admin member form and registration

EOF
)"
```

---

### Task 4: Portal profile first/last + avatar upload (backend + tests)

**Files:**
- Modify: `app/Http/Requests/Portal/UpdateProfileRequest.php`
- Modify: `app/Http/Requests/User/UpdateMemberProfileRequest.php`
- Modify: `app/Http/Controllers/Portal/ProfileController.php`
- Modify: `tests/Feature/Portal/ProfilePageTest.php`
- Modify: `resources/js/types/index.ts` (can wait until Task 6 UI, but prefer now for TS)

**Interfaces:**
- Portal PATCH `/profile` accepts: `first_name`, `last_name`, `title`, `location`, optional `avatar` file
- Rejects `avatar_url` URL edits from portal form
- Stores avatar on `public` disk `avatars/`, sets `avatar_url` to public URL

- [ ] **Step 1: Rewrite ProfilePageTest (failing)**

```php
public function test_member_can_update_profile(): void
{
    [$user, $member] = $this->createPortalUser();

    $this->actingAs($user)
        ->patch('/profile', [
            'first_name' => 'Updated',
            'last_name' => 'Name',
            'title' => 'Engineer',
            'location' => 'Texas',
        ])
        ->assertRedirect(route('portal.profile'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('members', [
        'id' => $member->id,
        'first_name' => 'Updated',
        'last_name' => 'Name',
        'name' => 'Updated Name',
        'title' => 'Engineer',
        'location' => 'Texas',
    ]);
}

public function test_member_can_upload_avatar(): void
{
    [$user, $member] = $this->createPortalUser();
    Storage::fake('public');

    $file = \Illuminate\Http\UploadedFile::fake()->image('avatar.jpg', 200, 200);

    $this->actingAs($user)
        ->patch('/profile', [
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'title' => null,
            'location' => null,
            'avatar' => $file,
        ])
        ->assertRedirect(route('portal.profile'));

    $member->refresh();
    $this->assertNotNull($member->avatar_url);
    $this->assertStringContainsString('avatars/', $member->avatar_url);
}

// createPortalUser must set first_name/last_name via MemberName::split($user->name)
```

Add `use Illuminate\Support\Facades\Storage;`

- [ ] **Step 2: Run ProfilePageTest — expect fail**

Run: `php artisan test --filter=ProfilePageTest`

Expected: FAIL (validation / fillable)

- [ ] **Step 3: Update UpdateProfileRequest**

```php
public function rules(): array
{
    return [
        'first_name' => ['required', 'string', 'max:255'],
        'last_name' => ['nullable', 'string', 'max:255'],
        'title' => ['nullable', 'string', 'max:255'],
        'location' => ['nullable', 'string', 'max:255'],
        'avatar' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
    ];
}
```

- [ ] **Step 4: Update Portal ProfileController**

```php
use Illuminate\Support\Facades\Storage;

public function update(UpdateProfileRequest $request)
{
    $member = $request->member();
    abort_unless($member, 403);

    $data = $request->safe()->only(['first_name', 'last_name', 'title', 'location']);

    if ($request->hasFile('avatar')) {
        $path = $request->file('avatar')->store('avatars', 'public');
        $data['avatar_url'] = Storage::disk('public')->url($path);
    }

    $member->fill($data);
    $member->save();

    return redirect()
        ->route('portal.profile')
        ->with('success', 'Profile updated.');
}
```

- [ ] **Step 5: Update API UpdateMemberProfileRequest**

```php
return [
    'first_name' => ['sometimes', 'string', 'max:255'],
    'last_name' => ['sometimes', 'nullable', 'string', 'max:255'],
    'title' => ['sometimes', 'nullable', 'string', 'max:255'],
    'location' => ['sometimes', 'nullable', 'string', 'max:255'],
    'avatar_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
];
```

(API may still accept `avatar_url` URL for non-portal clients; portal uses file upload.)

- [ ] **Step 6: Run tests**

Run: `php artisan test --filter=ProfilePageTest`

Expected: PASS

- [ ] **Step 7: Commit**

```bash
git add app/Http/Requests/Portal/UpdateProfileRequest.php app/Http/Requests/User/UpdateMemberProfileRequest.php app/Http/Controllers/Portal/ProfileController.php tests/Feature/Portal/ProfilePageTest.php
git commit -m "$(cat <<'EOF'
feat: portal profile first/last name and avatar upload

EOF
)"
```

---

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

### Task 6: Portal AddressAutocomplete + profile UI

**Files:**
- Modify: `package.json` / `package-lock.json` via npm install
- Create: `resources/js/components/portal/address-autocomplete.tsx`
- Modify: `resources/js/pages/portal/profile.tsx`
- Modify: `resources/js/types/index.ts`
- Modify: `resources/css/app.css` or import CSS in the component

**Interfaces:**
- Consumes: `import.meta.env.VITE_GEOAPIFY_API_KEY`
- Produces: `<AddressAutocomplete value onChange id />` used by profile page
- Profile form uses `useForm` with `forceFormData: true` when uploading avatar

- [ ] **Step 1: Install packages**

```bash
npm install @geoapify/geocoder-autocomplete @geoapify/react-geocoder-autocomplete
```

- [ ] **Step 2: Update MemberProfile type**

```ts
export interface MemberProfile {
    id: string;
    email: string;
    name: string;
    first_name: string;
    last_name: string;
    // ...existing fields
}
```

- [ ] **Step 3: Create AddressAutocomplete**

```tsx
import { Input } from '@/components/ui/input';
import {
    GeoapifyContext,
    GeoapifyGeocoderAutocomplete,
} from '@geoapify/react-geocoder-autocomplete';
import '@geoapify/geocoder-autocomplete/styles/minimal.css';

type AddressAutocompleteProps = {
    id?: string;
    value: string;
    onChange: (value: string) => void;
    disabled?: boolean;
};

export function AddressAutocomplete({ id, value, onChange, disabled }: AddressAutocompleteProps) {
    const apiKey = import.meta.env.VITE_GEOAPIFY_API_KEY as string | undefined;

    if (!apiKey) {
        return (
            <Input
                id={id}
                value={value}
                disabled={disabled}
                onChange={(e) => onChange(e.target.value)}
                placeholder="Location / address"
            />
        );
    }

    return (
        <div id={id} className="geoapify-autocomplete min-w-0 w-full">
            <GeoapifyContext apiKey={apiKey}>
                <GeoapifyGeocoderAutocomplete
                    placeholder="Start typing an address..."
                    value={value}
                    placeSelect={(place) => {
                        const formatted = place?.properties?.formatted ?? '';
                        onChange(formatted);
                    }}
                    onUserInput={(text) => onChange(text)}
                />
            </GeoapifyContext>
        </div>
    );
}
```

Tune `placeSelect` / `onUserInput` prop names to match installed package typings.

- [ ] **Step 4: Rewrite portal profile form fields**

Key changes in `resources/js/pages/portal/profile.tsx`:

```tsx
type ProfileFormData = {
    first_name: string;
    last_name: string;
    title: string;
    location: string;
    avatar: File | null;
};

const { data, setData, post, processing, errors, progress } = useForm<ProfileFormData>({
    first_name: member?.first_name ?? '',
    last_name: member?.last_name ?? '',
    title: member?.title ?? '',
    location: member?.location ?? '',
    avatar: null,
});

// Prefer router with method spoofing if patch+files is awkward:
const submit = (event: React.FormEvent) => {
    event.preventDefault();
    post('/profile', {
        forceFormData: true,
        // If route is PATCH only, use:
        // headers / _method — or change route to post, or use router.post with `_method: 'patch'`
    });
};
```

If Inertia file uploads require POST: change route to `Route::match(['patch','post'], ...)` **or** keep PATCH and use:

```tsx
router.post('/profile', { ...data, _method: 'patch', avatar: data.avatar }, { forceFormData: true });
```

Preferred: update `routes/web.php` to accept post for update **or** use Inertia `transform` with `_method`.

Avatar UX:

- Hidden `<input type="file" accept="image/jpeg,image/png,image/webp" ref={fileRef} />`
- Clicking Avatar / “Change photo” triggers `fileRef.current?.click()`
- `onChange` → `setData('avatar', file)` + local `URL.createObjectURL` preview
- Remove Avatar URL field entirely
- Location field uses `<AddressAutocomplete value={data.location} onChange={(v) => setData('location', v)} />`
- First/Last side by side via existing `FormField` half-width pattern

Display name in summary: prefer `member.name` (synced) or `trim(first + ' ' + last)`.

- [ ] **Step 5: Ensure Vite env**

Confirm `.env` has:

```env
GEOAPIFY_API_KEY=...
VITE_GEOAPIFY_API_KEY="${GEOAPIFY_API_KEY}"
```

Restart `npm run dev` after changing Vite env vars.

- [ ] **Step 6: Manual smoke (portal)**

1. Open `/profile`.
2. Edit first/last; save; confirm header name updates.
3. Type location; pick suggestion; save; reload.
4. Click avatar; upload image; save; confirm new photo.

- [ ] **Step 7: Run related tests**

```bash
php artisan test --filter="ProfilePageTest|MemberName|FilamentCrudTest|RegistrationTest"
```

Expected: PASS

- [ ] **Step 8: Commit**

```bash
git add package.json package-lock.json resources/js/components/portal/address-autocomplete.tsx resources/js/pages/portal/profile.tsx resources/js/types/index.ts routes/web.php
git commit -m "$(cat <<'EOF'
feat: portal profile Geoapify location and avatar click-upload

EOF
)"
```

---

### Task 7: Final verification sweep

**Files:** none new — fix any leftover `name`-only Member creates

- [ ] **Step 1: Grep for incomplete member creates**

```bash
rg "Member::(query\(\)->)?create\(|'name' =>" database/factories app tests --glob "*.php"
```

Fix any member create missing `first_name`/`last_name`.

- [ ] **Step 2: Full targeted suite**

```bash
php artisan test --filter="MemberName|MemberNameSync|ProfilePage|FilamentCrud|Registration|AdminFilamentResources"
```

Expected: all PASS

- [ ] **Step 3: Confirm secrets**

- `.env` has key; `.env.example` has empty placeholders only
- No API key string in committed PHP/TS/Blade source

- [ ] **Step 4: Commit any leftover fixes**

```bash
git add -A
git status
# commit only intentional fixes
git commit -m "$(cat <<'EOF'
fix: finish member profile name and location rollout

EOF
)"
```

---

## Spec coverage checklist

| Spec requirement | Task |
|------------------|------|
| `first_name` / `last_name` columns + backfill | Task 2 |
| Keep `name` synced | Task 1–2 |
| Do not change `users.name` | Global / Task 3 registration keeps single auth name |
| Geoapify library + env key | Tasks 5–6 |
| Shared portal AddressAutocomplete | Task 6 |
| Filament location autocomplete | Task 5 |
| Portal first/last UI | Task 6 |
| Portal click avatar upload | Tasks 4 + 6 |
| Registration sets first/last | Task 3 |
| Tests | Tasks 1–4, 7 |
| Missing key → plain text | Tasks 5–6 |

## Self-review notes

- No TBD placeholders left; Filament CDN global export called out with Vite asset fallback if UMD shape differs.
- Portal file upload notes PATCH vs `_method` spoofing explicitly.
- `UpdateMemberProfileRequest` (API) keeps optional `avatar_url` URL; portal uses file — intentional split.
