<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Services\Admin\AuditLogger;
use App\Services\Content\SiteSettings as SiteSettingsStore;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;

class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 21;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) (auth()->user()?->isAdmin() ?? false);
    }

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $settings = app(SiteSettingsStore::class);

        $this->form->fill([
            'contact_email' => $settings->get('contact_email'),
            'contact_phone' => $settings->get('contact_phone'),
            'whatsapp_number' => $settings->whatsappNumber(),
            'facebook_url' => $settings->get('facebook_url'),
            'instagram_url' => $settings->get('instagram_url'),
            'internal_notice_email' => $settings->get('internal_notice_email'),
            'billing_email' => $settings->get('billing_email'),
        ]);
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.cms.settings');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.cms.group');
    }

    public function getTitle(): string
    {
        return __('admin.cms.settings');
    }

    public function getHeading(): string
    {
        return __('admin.cms.settings_heading');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Text::make(__('admin.cms.settings_intro'))->color('gray'),
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.cms.sections.contact'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('contact_email')
                            ->label(__('admin.cms.fields.contact_email'))
                            ->email()
                            ->maxLength(255),
                        TextInput::make('contact_phone')
                            ->label(__('admin.cms.fields.contact_phone'))
                            ->tel()
                            ->maxLength(40),
                        TextInput::make('whatsapp_number')
                            ->label(__('admin.cms.fields.whatsapp_number'))
                            ->rules(['nullable', 'regex:/^\d{8,15}$/'])
                            ->maxLength(15),
                    ]),
                Section::make(__('admin.cms.sections.social'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('facebook_url')
                            ->label(__('admin.cms.fields.facebook_url'))
                            ->rules(['nullable', 'url', 'starts_with:https://'])
                            ->maxLength(255),
                        TextInput::make('instagram_url')
                            ->label(__('admin.cms.fields.instagram_url'))
                            ->rules(['nullable', 'url', 'starts_with:https://'])
                            ->maxLength(255),
                    ]),
                Section::make(__('admin.cms.sections.mailboxes'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('internal_notice_email')
                            ->label(__('admin.cms.fields.internal_notice_email'))
                            ->email()
                            ->maxLength(255),
                        TextInput::make('billing_email')
                            ->label(__('admin.cms.fields.billing_email'))
                            ->email()
                            ->maxLength(255),
                    ]),
            ])
            ->statePath('data');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('saveSettings')
                ->label(__('admin.actions.save'))
                ->icon('heroicon-o-check')
                ->action(fn () => $this->save()),
        ];
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $state = $this->form->getState();
        $audit = app(AuditLogger::class);
        $stored = $this->storedValues();

        foreach (SiteSettingsStore::KEYS as $key) {
            $value = $state[$key] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $value = $value === '' ? null : $value;
            $before = $stored[$key] ?? null;

            if ($value === null) {
                SiteSetting::query()->whereKey($key)->first()?->delete();
            } else {
                SiteSetting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => $value, 'updated_by' => auth()->id()],
                );
            }

            if ($before !== $value) {
                $audit->log(
                    'site_setting.updated',
                    'site_setting',
                    null,
                    ['key' => $key, 'value' => $before],
                    ['key' => $key, 'value' => $value],
                );
            }
        }

        Notification::make()->success()->title(__('admin.cms.saved'))->send();
    }

    /**
     * @return array<string, string|null>
     */
    private function storedValues(): array
    {
        return SiteSetting::query()
            ->whereIn('key', SiteSettingsStore::KEYS)
            ->pluck('value', 'key')
            ->all();
    }
}
