<?php

namespace Tests\Feature;

use Tests\TestCase;

class StorageLinkTest extends TestCase
{
    public function test_storage_link_mapping_is_configured(): void
    {
        $links = config('filesystems.links');

        $this->assertArrayHasKey(public_path('storage'), $links);
        $this->assertSame(storage_path('app/public'), $links[public_path('storage')]);
    }
}
