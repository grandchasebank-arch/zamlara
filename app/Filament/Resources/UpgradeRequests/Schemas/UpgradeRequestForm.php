<?php

namespace App\Filament\Resources\UpgradeRequests\Schemas;

use App\Enums\UpgradeRequestStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UpgradeRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Request')
                    ->columns(2)
                    ->schema([
                        Select::make('member_id')
                            ->label('Member')
                            ->relationship('member', 'name')
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('from_tier')->disabled()->dehydrated(),
                        TextInput::make('to_tier')->disabled()->dehydrated(),
                        Select::make('status')
                            ->options(UpgradeRequestStatus::class)
                            ->required(),
                        TextInput::make('funded_amount')->numeric()->prefix('$')->disabled()->dehydrated(),
                        Toggle::make('fully_funded')->disabled()->dehydrated(),
                        DateTimePicker::make('reviewed_at')->disabled()->dehydrated(),
                        Textarea::make('admin_notes')->rows(4)->columnSpanFull(),
                    ]),
            ]);
    }
}
