<?php

namespace App\Filament\Resources\Badges\Schemas;

use App\Models\Tier;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BadgeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Badge details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->required()->maxLength(255),
                        Select::make('tier_required')
                            ->label('Required tier')
                            ->options(fn (): array => Tier::query()->orderBy('rank')->pluck('name', 'name')->all())
                            ->required()
                            ->searchable(),
                        TextInput::make('icon_url')->url()->maxLength(2048)->columnSpanFull(),
                        Textarea::make('description')->rows(3)->columnSpanFull(),
                        Toggle::make('allows_event_booking')->label('Event booking'),
                        Toggle::make('allows_guest_pass')->label('Guest pass'),
                    ]),
            ]);
    }
}
