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

