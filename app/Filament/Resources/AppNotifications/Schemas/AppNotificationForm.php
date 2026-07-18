<?php

namespace App\Filament\Resources\AppNotifications\Schemas;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AppNotificationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Notification')
                    ->schema([
                        Select::make('member_id')
                            ->label('Member')
                            ->relationship('member', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Hidden::make('type')->default('system'),
                        TextInput::make('title')->required()->maxLength(255),
                        Textarea::make('message')->required()->rows(4),
                        Toggle::make('send_email')
                            ->label('Also send email')
                            ->default(false),
                    ]),
            ]);
    }
}
