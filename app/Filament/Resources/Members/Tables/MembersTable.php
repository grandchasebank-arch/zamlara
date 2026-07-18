<?php

namespace App\Filament\Resources\Members\Tables;

use App\Enums\MemberStatus;
use App\Models\Member;
use App\Services\NotificationService;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (MemberStatus $state): string => $state->label())
                    ->color(fn (MemberStatus $state): string => match ($state) {
                        MemberStatus::Active => 'success',
                        MemberStatus::Inactive => 'gray',
                        MemberStatus::Blocked => 'danger',
                        MemberStatus::Dormant => 'warning',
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
                SelectFilter::make('status')
                    ->options(collect(MemberStatus::cases())->mapWithKeys(
                        fn (MemberStatus $status): array => [$status->value => $status->label()],
                    )->all()),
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
                            Toggle::make('send_email')
                                ->label('Also send email')
                                ->default(false),
                        ])
                        ->action(function (Collection $records, array $data, NotificationService $notifications): void {
                            foreach ($records as $member) {
                                if ($data['send_email'] ?? false) {
                                    $notifications->notifyMemberMessage(
                                        $member,
                                        $data['title'],
                                        $data['message'],
                                    );

                                    continue;
                                }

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
