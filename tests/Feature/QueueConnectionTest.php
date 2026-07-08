<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ExampleQueueJob;
use Tests\TestCase;

class QueueConnectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_queue_connection_is_configured(): void
    {
        $connection = config('queue.connections.database');

        $this->assertSame('database', $connection['driver']);
        $this->assertSame('jobs', $connection['table']);
        $this->assertSame('database-uuids', config('queue.failed.driver'));
    }

    public function test_env_example_uses_database_queue_connection(): void
    {
        $env = file_get_contents(base_path('.env.example'));

        $this->assertIsString($env);
        $this->assertStringContainsString('QUEUE_CONNECTION=database', $env);
    }

    public function test_dispatched_job_is_persisted_to_jobs_table(): void
    {
        config(['queue.default' => 'database']);

        ExampleQueueJob::dispatch();

        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseHas('jobs', [
            'queue' => 'default',
        ]);
    }
}
