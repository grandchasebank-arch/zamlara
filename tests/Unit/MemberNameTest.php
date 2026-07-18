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
