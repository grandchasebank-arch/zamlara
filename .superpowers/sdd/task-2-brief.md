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

