<?php

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Models\Settings;
use App\Support\AvatarStorage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\CanUseDatabaseTransactions;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Locked;
use Throwable;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ManageSettings extends Page
{
    use CanUseDatabaseTransactions;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::System;

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $slug = 'settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    #[Locked]
    public Settings $settings;

    public function mount(): void
    {
        $this->settings = Settings::current();
        $this->fillForm();
    }

    protected function fillForm(): void
    {
        $data = $this->settings->attributesToArray();

        if (isset($data['logo_url'])) {
            $data['logo_url'] = AvatarStorage::normalizeStoredPath($data['logo_url']);
        }

        $this->form->fill($data);
    }

    public function save(): void
    {
        try {
            $this->beginDatabaseTransaction();

            $data = $this->form->getState();

            if (isset($data['logo_url'])) {
                $data['logo_url'] = AvatarStorage::normalizeStoredPath($data['logo_url']);
            }

            $this->settings->update($data);
        } catch (Halt $exception) {
            $exception->shouldRollbackDatabaseTransaction() ?
                $this->rollBackDatabaseTransaction() :
                $this->commitDatabaseTransaction();

            return;
        } catch (Throwable $exception) {
            $this->rollBackDatabaseTransaction();

            throw $exception;
        }

        $this->commitDatabaseTransaction();

        Notification::make()
            ->success()
            ->title('Settings saved')
            ->send();
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema
            ->operation('edit')
            ->model($this->settings)
            ->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Site')
                    ->columns(2)
                    ->schema([
                        TextInput::make('site_name')->required()->maxLength(255),
                        TextInput::make('site_tagline')->maxLength(255),
                        FileUpload::make('logo_url')
                            ->label('Site logo')
                            ->image()
                            ->disk('public')
                            ->directory('logos')
                            ->visibility('public')
                            ->maxSize(5120)
                            ->helperText('JPEG, PNG, or WebP. Max 5 MB.'),
                        TextInput::make('support_email')->email()->maxLength(255),
                        Toggle::make('maintenance_mode'),
                        Toggle::make('upgrade_enabled'),
                    ]),
                Section::make('Company')
                    ->columns(2)
                    ->schema([
                        TextInput::make('company_name')->maxLength(255),
                        TextInput::make('company_phone')->maxLength(255),
                        TextInput::make('company_website')->url()->maxLength(255),
                        Textarea::make('company_address')->rows(2)->columnSpanFull(),
                    ]),
                Section::make('Mail')
                    ->columns(2)
                    ->schema([
                        TextInput::make('mail_from_name')->maxLength(255),
                        TextInput::make('mail_from_email')->email()->maxLength(255),
                        TextInput::make('mail_reply_to')->email()->maxLength(255),
                    ]),
            ]);
    }

    /**
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Save settings')
                ->submit('save')
                ->keyBindings(['mod+s']),
        ];
    }

    public function getTitle(): string|Htmlable
    {
        return 'Settings';
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make($this->getFormActions())
                            ->alignment($this->getFormActionsAlignment())
                            ->key('form-actions'),
                    ]),
            ]);
    }
}
