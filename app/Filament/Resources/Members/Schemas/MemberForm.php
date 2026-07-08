<?php

namespace App\Filament\Resources\Members\Schemas;

use App\Enums\MemberClearance;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\Tier;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account link')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->label('Linked user')
                            ->relationship('user', 'email')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        TextInput::make('email')
                            ->email()
                            ->required()
                            ->maxLength(255),
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                    ]),
                Section::make('Membership')
                    ->columns(2)
                    ->schema([
                        Select::make('tier')
                            ->options(fn (): array => Tier::query()->orderBy('rank')->pluck('name', 'name')->all())
                            ->required()
                            ->searchable(),
                        Select::make('badge_id')
                            ->label('Badge')
                            ->relationship('badge', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Select::make('status')
                            ->options(MemberStatus::class)
                            ->required(),
                        Select::make('role')
                            ->options(MemberRole::class)
                            ->required(),
                        Select::make('clearance')
                            ->options(MemberClearance::class)
                            ->required(),
                    ]),
                Section::make('Profile')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')->maxLength(255),
                        TextInput::make('location')->maxLength(255),
                        DatePicker::make('member_since'),
                        TextInput::make('avatar_url')->url()->maxLength(2048),
                        TextInput::make('display_level')
                            ->disabled()
                            ->dehydrated(false),
                    ]),
            ]);
    }
}
