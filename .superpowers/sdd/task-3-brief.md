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

