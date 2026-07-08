<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Item 53 — sessions_custom table removed (Sanctum-only).
 */
class SessionsCustomTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_sessions_custom_table_does_not_exist_after_migrate(): void
    {
        $this->assertFalse(Schema::hasTable('sessions_custom'));
    }
}
