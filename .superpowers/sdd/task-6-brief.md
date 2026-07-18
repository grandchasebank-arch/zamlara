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

