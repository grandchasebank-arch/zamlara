<?php

namespace App\Filament\Resources\FeatureFlags\RelationManagers;

use App\Models\Member;
use App\Support\AdminMember;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MemberOverridesRelationManager extends RelationManager
{
    protected static string $relationship = 'memberOverrides';

    protected static ?string $title = 'Member overrides';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('member_id')
                    ->label('Member')
                    ->relationship('member', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Toggle::make('enabled')->default(true)->required(),
                Textarea::make('note')->rows(2)->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('member.name')->label('Member')->searchable(),
                IconColumn::make('enabled')->boolean(),
                TextColumn::make('setByMember.name')->label('Set by')->placeholder('—'),
                TextColumn::make('note')->limit(40)->placeholder('—'),
                TextColumn::make('created_at')->dateTime(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['flag_key'] = $this->getOwnerRecord()->getKey();
                        $data['set_by'] = $this->adminMemberId();
                        $data['created_at'] = now();

                        return $data;
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    private function adminMemberId(): ?string
    {
        $member = AdminMember::resolve();

        return $member instanceof Member ? $member->id : null;
    }
}
