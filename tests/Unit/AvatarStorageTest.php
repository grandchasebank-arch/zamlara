<?php

namespace Tests\Unit;

use App\Support\AvatarStorage;
use PHPUnit\Framework\TestCase;

class AvatarStorageTest extends TestCase
{
    public function test_normalizes_absolute_localhost_url_to_disk_path(): void
    {
        $this->assertSame(
            'avatars/01KXSZA01BMK40EWBYAVTKY8ZW.jpg',
            AvatarStorage::normalizeStoredPath('http://localhost:8000/storage/avatars/01KXSZA01BMK40EWBYAVTKY8ZW.jpg'),
        );
    }

    public function test_public_url_returns_same_origin_relative_path(): void
    {
        $this->assertSame(
            '/storage/avatars/photo.jpg',
            AvatarStorage::publicUrl('avatars/photo.jpg'),
        );
    }

    public function test_public_url_rewrites_legacy_absolute_storage_url_to_relative(): void
    {
        $this->assertSame(
            '/storage/avatars/photo.jpg',
            AvatarStorage::publicUrl('http://localhost:8000/storage/avatars/photo.jpg'),
        );
    }

    public function test_external_urls_are_preserved(): void
    {
        $url = 'https://cdn.example.com/avatar.png';

        $this->assertSame($url, AvatarStorage::normalizeStoredPath($url));
        $this->assertSame($url, AvatarStorage::publicUrl($url));
    }
}
