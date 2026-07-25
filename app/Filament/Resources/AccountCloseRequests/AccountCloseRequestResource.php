<?php

namespace App\Filament\Resources\AccountCloseRequests;

use App\Enums\AdminNavigationGroup;
use App\Filament\Resources\AccountCloseRequests\Pages\ListAccountCloseRequests;
use App\Filament\Resources\AccountCloseRequests\Tables\AccountCloseRequestsTable;
use App\Models\AccountCloseRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class AccountCloseRequestResource extends Resource
{
    protected static ?string $model = AccountCloseRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNoSymbol;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::UserManagement;

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Close requests';

    protected static ?string $modelLabel = 'Close request';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return AccountCloseRequestsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAccountCloseRequests::route('/'),
        ];
    }
}
