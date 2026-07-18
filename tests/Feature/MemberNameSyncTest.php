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
