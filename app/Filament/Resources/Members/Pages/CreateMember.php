<?php

namespace App\Filament\Resources\Members\Pages;

use App\Filament\Resources\Members\MemberResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;

class CreateMember extends CreateRecord
{
    protected static string $resource = MemberResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! isset($data['avatar_url']) || ! is_string($data['avatar_url']) || $data['avatar_url'] === '') {
            return $data;
        }

        if (str_starts_with($data['avatar_url'], 'http://') || str_starts_with($data['avatar_url'], 'https://')) {
            return $data;
        }

        $data['avatar_url'] = Storage::disk('public')->url($data['avatar_url']);

        return $data;
    }
}
