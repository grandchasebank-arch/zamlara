<?php

namespace App\Filament\Resources\Members\Tables;

use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\Member;
use App\Services\NotificationService;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class MembersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->striped()
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('avatar_url')
                    ->label('')
                    ->circular()
                    ->defaultImageUrl(fn (Member $record): string => 'https://ui-avatars.com/api/?name='.urlencode($record->name).'&background=EAB308&color=fff'),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Member $record): string => $record->email),
                TextColumn::make('tier')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                TextColumn::make('role')
                    ->badge()
                    ->color(fn (MemberRole $state): string => $state === MemberRole::Admin ? 'warning' : 'info'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (MemberStatus $state): string => match ($state) {
                        MemberStatus::Active => 'success',
                        MemberStatus::Inactive => 'danger',
                    }),
                TextColumn::make('user.email')
                    ->label('Login account')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Joined')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('tier')
                    ->options(fn (): array => Member::query()->distinct()->orderBy('tier')->pluck('tier', 'tier')->all()),
                SelectFilter::make('role')
                    ->options([
                        'member' => 'Member',
                        'admin' => 'Admin',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        MemberStatus::Active->value => 'Active',
                        MemberStatus::Inactive->value => 'Inactive',
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Manage'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('notify')
                        ->label('Send notification')
                        ->icon('heroicon-o-bell')
                        ->form([
                            TextInput::make('title')->required()->maxLength(255),
                            Textarea::make('message')->required()->rows(4),
                        ])
                        ->action(function (Collection $records, array $data, NotificationService $notifications): void {
                            foreach ($records as $member) {
                                $notifications->create(
                                    $member,
                                    'system',
                                    $data['title'],
                                    $data['message'],
                                );
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }
}
