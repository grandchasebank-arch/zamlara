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

