# Review package Task 1
BASE: 79874e22f0e0dfb3edea864af1c577ad5a551916
HEAD: b3013b565428b6b71e6591e578332ac67e96bf34

## Commits
b3013b5 feat: add MemberName split/join helper

## Stat
 app/Support/MemberName.php    | 30 ++++++++++++++++++++++++++++++  tests/Unit/MemberNameTest.php | 39 +++++++++++++++++++++++++++++++++++++++  2 files changed, 69 insertions(+)

## Diff
```
diff --git a/app/Support/MemberName.php b/app/Support/MemberName.php new file mode 100644 index 0000000..9539050 --- /dev/null +++ b/app/Support/MemberName.php @@ -0,0 +1,30 @@ +<?php + +namespace App\Support; + +class MemberName +{ +    /** +     * @return array{first_name: string, last_name: string} +     */ +    public static function split(string $fullName): array +    { +        $normalized = trim(preg_replace('/\s+/u', ' ', $fullName) ?? ''); + +        if ($normalized === '') { +            return ['first_name' => '', 'last_name' => '']; +        } + +        $parts = explode(' ', $normalized, 2); + +        return [ +            'first_name' => $parts[0], +            'last_name' => $parts[1] ?? '', +        ]; +    } + +    public static function join(string $firstName, string $lastName): string +    { +        return trim($firstName.' '.$lastName); +    } +} diff --git a/tests/Unit/MemberNameTest.php b/tests/Unit/MemberNameTest.php new file mode 100644 index 0000000..9095817 --- /dev/null +++ b/tests/Unit/MemberNameTest.php @@ -0,0 +1,39 @@ +<?php + +namespace Tests\Unit; + +use App\Support\MemberName; +use PHPUnit\Framework\TestCase; + +class MemberNameTest extends TestCase +{ +    public function test_split_two_word_name(): void +    { +        $this->assertSame( +            ['first_name' => 'John', 'last_name' => 'Smith'], +            MemberName::split('John Smith'), +        ); +    } + +    public function test_split_single_word_name(): void +    { +        $this->assertSame( +            ['first_name' => 'Madonna', 'last_name' => ''], +            MemberName::split('Madonna'), +        ); +    } + +    public function test_split_collapses_whitespace_and_keeps_rest_as_last(): void +    { +        $this->assertSame( +            ['first_name' => 'Mary', 'last_name' => 'Jane Watson'], +            MemberName::split('  Mary   Jane Watson  '), +        ); +    } + +    public function test_join_trims_and_skips_empty_last(): void +    { +        $this->assertSame('John Smith', MemberName::join('John', 'Smith')); +        $this->assertSame('Madonna', MemberName::join('Madonna', '')); +    } +}
```
