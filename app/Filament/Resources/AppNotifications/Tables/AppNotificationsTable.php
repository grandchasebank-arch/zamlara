<?php

namespace App\Filament\Resources\AppNotifications\Tables;

use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AppNotificationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('member.name')->label('Member')->searchable(),
                TextColumn::make('type')->badge(),
                TextColumn::make('title')->searchable()->limit(40),
                IconColumn::make('read')->boolean()->label('Read'),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ]);
    }
}
