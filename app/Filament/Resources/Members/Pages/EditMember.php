<?php

namespace App\Filament\Resources\Members\Pages;

use App\Enums\MemberStatus;
use App\Exceptions\ApiDomainException;
use App\Filament\Resources\Members\MemberResource;
use App\Models\Admin;
use App\Models\Member;
use App\Models\User;
use App\Services\AdminWalletService;
use App\Services\NotificationService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class EditMember extends EditRecord
{
    protected static string $resource = MemberResource::class;

    private const DEFAULT_RESET_PASSWORD = 'password';

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('fundDebit')
                    ->label('Fund / Debit Account')
                    ->icon('heroicon-o-banknotes')
                    ->form([
                        Select::make('type')
                            ->options([
                                'fund' => 'Fund (credit)',
                                'debit' => 'Debit (withdraw)',
                            ])
                            ->required()
                            ->native(false),
                        TextInput::make('amount')
                            ->label('Amount (USD)')
                            ->numeric()
                            ->required()
                            ->minValue(0.01)
                            ->step(0.01),
                        Textarea::make('reason')
                            ->required()
                            ->rows(3)
                            ->maxLength(500),
                    ])
                    ->modalHeading('Fund / Debit Account')
                    ->modalSubmitActionLabel('Confirm')
                    ->action(function (array $data, AdminWalletService $wallets): void {
                        $this->runWalletAction(function () use ($data, $wallets): void {
                            $amount = (float) $data['amount'];
                            $reason = $data['reason'];
                            $admin = $this->currentAdmin();

                            if ($data['type'] === 'debit') {
                                $wallets->debit($this->getRecord(), $amount, $reason, $admin);

                                return;
                            }

                            $wallets->fund($this->getRecord(), $amount, $reason, $admin);
                        }, $data['type'] === 'debit' ? 'Wallet debited.' : 'Wallet funded.');
                    }),

                Action::make('transfer')
                    ->label('Transfer')
                    ->icon('heroicon-o-arrows-right-left')
                    ->form([
                        Select::make('to_member_id')
                            ->label('Transfer to')
                            ->options(fn (): array => Member::query()
                                ->whereKeyNot($this->getRecord()->getKey())
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (Member $row): array => [
                                    $row->id => "{$row->name} ({$row->email})",
                                ])
                                ->all())
                            ->searchable()
                            ->required(),
                        TextInput::make('amount')
                            ->label('Amount (USD)')
                            ->numeric()
                            ->required()
                            ->minValue(0.01)
                            ->step(0.01),
                        Textarea::make('reason')
                            ->required()
                            ->rows(3)
                            ->maxLength(500),
                    ])
                    ->modalHeading('Transfer funds')
                    ->modalSubmitActionLabel('Confirm transfer')
                    ->action(function (array $data, AdminWalletService $wallets): void {
                        $this->runWalletAction(function () use ($data, $wallets): void {
                            $to = Member::query()->findOrFail($data['to_member_id']);
                            $wallets->transfer(
                                $this->getRecord(),
                                $to,
                                (float) $data['amount'],
                                $data['reason'],
                                $this->currentAdmin(),
                            );
                        }, 'Transfer completed.');
                    }),

                Action::make('changeProfilePic')
                    ->label('Change Profile Pic')
                    ->icon('heroicon-o-camera')
                    ->form([
                        FileUpload::make('avatar')
                            ->label('Profile photo')
                            ->image()
                            ->avatar()
                            ->disk('public')
                            ->directory('avatars')
                            ->visibility('public')
                            ->imageEditor()
                            ->required()
                            ->maxSize(5120),
                    ])
                    ->modalHeading('Change Profile Pic')
                    ->modalSubmitActionLabel('Upload')
                    ->action(function (array $data): void {
                        $path = $data['avatar'];
                        $url = Storage::disk('public')->url($path);
                        $this->getRecord()->update(['avatar_url' => $url]);
                        $this->refreshRecord();
                        Notification::make()->title('Profile photo updated.')->success()->send();
                    }),

                Action::make('resetPassword')
                    ->label('Reset Password')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->visible(fn (): bool => $this->getRecord()->user !== null)
                    ->requiresConfirmation()
                    ->modalHeading('Reset password?')
                    ->modalDescription('This will set the linked login password to "'.self::DEFAULT_RESET_PASSWORD.'". The member should change it after signing in.')
                    ->modalSubmitActionLabel('Reset password')
                    ->action(function (): void {
                        $user = $this->getRecord()->user;

                        if ($user === null) {
                            Notification::make()->title('No linked login account.')->danger()->send();

                            return;
                        }

                        $user->forceFill([
                            'password' => Hash::make(self::DEFAULT_RESET_PASSWORD),
                        ])->save();

                        Notification::make()
                            ->title('Password reset to "'.self::DEFAULT_RESET_PASSWORD.'".')
                            ->success()
                            ->send();
                    }),

                Action::make('toggleDormant')
                    ->label(fn (): string => $this->getRecord()->status === MemberStatus::Dormant
                        ? 'Turn Off Dormant Account'
                        : 'Turn On Dormant Account')
                    ->icon('heroicon-o-moon')
                    ->requiresConfirmation()
                    ->modalHeading(fn (): string => $this->getRecord()->status === MemberStatus::Dormant
                        ? 'Reactivate this account?'
                        : 'Mark account as dormant?')
                    ->modalDescription(fn (): string => $this->getRecord()->status === MemberStatus::Dormant
                        ? 'Status will be set back to Active.'
                        : 'Status will be set to Dormant. The member will not be treated as active.')
                    ->action(function (): void {
                        /** @var Member $record */
                        $record = $this->getRecord();
                        $record->update([
                            'status' => $record->status === MemberStatus::Dormant
                                ? MemberStatus::Active
                                : MemberStatus::Dormant,
                        ]);
                        $this->refreshRecord();
                        Notification::make()->title('Account status updated.')->success()->send();
                    }),

                Action::make('clearAccount')
                    ->label('Clear Account')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Clear wallet balance?')
                    ->modalDescription(fn (): string => 'This will withdraw the full wallet balance ($'
                        .number_format($this->getRecord()->balanceFloatNum, 2)
                        .') and set it to $0.00.')
                    ->modalSubmitActionLabel('Clear balance')
                    ->action(function (AdminWalletService $wallets): void {
                        $this->runWalletAction(function () use ($wallets): void {
                            $wallets->clear(
                                $this->getRecord(),
                                'Admin cleared account balance',
                                $this->currentAdmin(),
                            );
                        }, 'Wallet cleared.');
                    }),

                Action::make('sendEmail')
                    ->label('Send Email')
                    ->icon('heroicon-o-envelope')
                    ->form([
                        TextInput::make('title')->required()->maxLength(255),
                        Textarea::make('message')->required()->rows(4),
                        Toggle::make('send_email')
                            ->label('Also send email (not just in-app)')
                            ->default(true),
                    ])
                    ->modalHeading('Send message')
                    ->modalSubmitActionLabel('Send')
                    ->action(function (array $data, NotificationService $notifications): void {
                        /** @var Member $record */
                        $record = $this->getRecord();

                        if ($data['send_email'] ?? false) {
                            $notifications->notifyMemberMessage($record, $data['title'], $data['message']);
                        } else {
                            $notifications->create($record, 'system', $data['title'], $data['message']);
                        }

                        Notification::make()->title('Message sent.')->success()->send();
                    }),

                Action::make('impersonate')
                    ->label('Log in as customer')
                    ->icon('heroicon-o-arrow-right-on-rectangle')
                    ->color('success')
                    ->visible(fn (): bool => $this->getRecord()->user_id !== null)
                    ->requiresConfirmation()
                    ->modalHeading('Log in as this customer?')
                    ->modalDescription('You will open the portal as this member while keeping your admin session.')
                    ->modalSubmitActionLabel('Continue as customer')
                    ->url(fn (): ?string => $this->getRecord()->user_id
                        ? route('admin.switch-user', $this->getRecord()->user_id)
                        : null)
                    ->openUrlInNewTab(),

                Action::make('loginActivity')
                    ->label('Login Activity')
                    ->icon('heroicon-o-clock')
                    ->modalHeading('Login Activity')
                    ->modalDescription('No login activity is recorded for this member yet. Activity tracking can be added later.')
                    ->modalSubmitActionLabel('Close')
                    ->action(fn () => null),

                Action::make('toggleBlock')
                    ->label(fn (): string => $this->getRecord()->status === MemberStatus::Blocked ? 'Unblock' : 'Block')
                    ->icon('heroicon-o-no-symbol')
                    ->color(fn (): string => $this->getRecord()->status === MemberStatus::Blocked ? 'success' : 'danger')
                    ->requiresConfirmation()
                    ->modalHeading(fn (): string => $this->getRecord()->status === MemberStatus::Blocked
                        ? 'Unblock this user?'
                        : 'Block this user?')
                    ->modalDescription(fn (): string => $this->getRecord()->status === MemberStatus::Blocked
                        ? 'Status will be set to Active.'
                        : 'Status will be set to Blocked. They will not be treated as an active member.')
                    ->action(function (): void {
                        /** @var Member $record */
                        $record = $this->getRecord();
                        $record->update([
                            'status' => $record->status === MemberStatus::Blocked
                                ? MemberStatus::Active
                                : MemberStatus::Blocked,
                        ]);
                        $this->refreshRecord();
                        Notification::make()->title('Account status updated.')->success()->send();
                    }),

                DeleteAction::make()
                    ->label(fn (): string => 'Delete '.$this->getRecord()->name)
                    ->requiresConfirmation()
                    ->modalHeading('Delete this user?')
                    ->modalDescription('This permanently deletes the member profile and the linked login account (if any).')
                    ->using(function (Member $record): bool {
                        $userId = $record->user_id;
                        $record->delete();

                        if ($userId) {
                            User::query()->whereKey($userId)->delete();
                        }

                        return true;
                    }),
            ])
                ->label('Actions')
                ->icon('heroicon-o-chevron-down')
                ->button()
                ->color('gray'),
        ];
    }

    public function getHeading(): string
    {
        /** @var Member $member */
        $member = $this->getRecord();

        return $member->name;
    }

    public function getSubheading(): ?string
    {
        /** @var Member $member */
        $member = $this->getRecord();

        return 'Wallet balance: $'.number_format($member->balanceFloatNum, 2)
            .' · '.$member->status->label();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->normalizeAvatarUrl($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (isset($data['avatar_url']) && is_string($data['avatar_url']) && str_contains($data['avatar_url'], '/storage/')) {
            $path = parse_url($data['avatar_url'], PHP_URL_PATH);
            if (is_string($path) && str_starts_with($path, '/storage/')) {
                $data['avatar_url'] = substr($path, strlen('/storage/'));
            }
        }

        return $data;
    }

    private function refreshRecord(): void
    {
        $this->refreshFormData(['status', 'avatar_url', 'name', 'email', 'tier']);
        $this->dispatch('$refresh');
    }

    private function currentAdmin(): ?Admin
    {
        $admin = Auth::guard('admin')->user();

        return $admin instanceof Admin ? $admin : null;
    }

    private function runWalletAction(callable $callback, string $successMessage): void
    {
        try {
            $callback();
        } catch (ApiDomainException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title($successMessage)
            ->success()
            ->send();

        $this->refreshRecord();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeAvatarUrl(array $data): array
    {
        if (! isset($data['avatar_url']) || ! is_string($data['avatar_url']) || $data['avatar_url'] === '') {
            return $data;
        }

        if (str_starts_with($data['avatar_url'], 'http://') || str_starts_with($data['avatar_url'], 'https://')) {
            return $data;
        }

        $data['avatar_url'] = Storage::disk('public')->url($data['avatar_url']);

        return $data;
    }
}
