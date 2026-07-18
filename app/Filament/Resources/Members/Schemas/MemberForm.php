<?php

namespace App\Filament\Resources\Members\Schemas;

use App\Enums\MemberClearance;
use App\Enums\MemberStatus;
use App\Models\Tier;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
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
                        TextInput::make('first_name')
                            ->label('First name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('last_name')
                            ->label('Last name')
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
                            ->options(collect(MemberStatus::cases())->mapWithKeys(
                                fn (MemberStatus $status): array => [$status->value => $status->label()],
                            )->all())
                            ->required(),
                        Select::make('clearance')
                            ->options(MemberClearance::class)
                            ->required(),
                    ]),
                Section::make('Profile')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('avatar_url')
                            ->label('Profile photo')
                            ->image()
                            ->avatar()
                            ->disk('public')
                            ->directory('avatars')
                            ->visibility('public')
                            ->imageEditor()
                            ->maxSize(5120)
                            ->helperText('Upload a photo (JPEG, PNG, WebP). Max 5 MB.'),
                        TextInput::make('title')->maxLength(255),
                        ViewField::make('location')
                            ->label('Location / address')
                            ->view('filament.forms.geoapify-location')
                            ->columnSpanFull(),
                        DatePicker::make('member_since'),
                        TextInput::make('display_level')
                            ->disabled()
                            ->dehydrated(false),
                    ]),
            ]);
    }
}
