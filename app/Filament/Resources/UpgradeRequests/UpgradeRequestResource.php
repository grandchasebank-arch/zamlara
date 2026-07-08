<?php

namespace App\Filament\Resources\UpgradeRequests;

use App\Enums\AdminNavigationGroup;
use App\Filament\Resources\UpgradeRequests\Pages\EditUpgradeRequest;
use App\Filament\Resources\UpgradeRequests\Pages\ListUpgradeRequests;
use App\Filament\Resources\UpgradeRequests\RelationManagers\PaymentReceiptsRelationManager;
use App\Filament\Resources\UpgradeRequests\Schemas\UpgradeRequestForm;
use App\Filament\Resources\UpgradeRequests\Tables\UpgradeRequestsTable;
use App\Models\UpgradeRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class UpgradeRequestResource extends Resource
{
    protected static ?string $model = UpgradeRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingUp;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Operations;

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Applications';

    protected static ?string $recordTitleAttribute = 'id';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return UpgradeRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UpgradeRequestsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            PaymentReceiptsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUpgradeRequests::route('/'),
            'edit' => EditUpgradeRequest::route('/{record}/edit'),
        ];
    }
}
