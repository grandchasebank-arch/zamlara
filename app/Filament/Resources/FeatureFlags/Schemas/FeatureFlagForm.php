<?php

namespace App\Filament\Resources\FeatureFlags\Schemas;

use App\Enums\FeatureFlagCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FeatureFlagForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Flag')
                    ->columns(2)
                    ->schema([
                        TextInput::make('key')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->disabledOn('edit')
                            ->dehydrated(),
                        TextInput::make('label')->required()->maxLength(255),
                        Select::make('category')
                            ->options(FeatureFlagCategory::class)
                            ->required(),
                        Toggle::make('enabled')->default(true),
                        Textarea::make('description')->rows(3)->columnSpanFull(),
                    ]),
            ]);
    }
}
