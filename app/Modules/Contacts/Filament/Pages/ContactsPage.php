<?php

namespace App\Modules\Contacts\Filament\Pages;

use App\Modules\Contacts\Models\Contact;
use App\Modules\Shared\Support\Filament\TranslatableTabs;
use App\Modules\Shared\Support\Media\MediaCollections;
use App\Modules\Shared\Support\Media\MediaUploadFactory;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ContactsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-phone';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.contacts-page';

    protected static ?string $title = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->canAccessContactsCms() ?? false;
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.contacts.title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.content');
    }

    public function getTitle(): string
    {
        return __('admin.contacts.title');
    }

    public ?array $data = [];

    public ?Contact $contact = null;

    public function boot(): void
    {
        $this->contact ??= Contact::current();
        $this->form->model($this->contact);
    }

    public function mount(): void
    {
        $this->contact = Contact::current();
        $state = $this->contact->toArray();

        $this->form->model($this->contact)->fill($this->prepareFormState($state));
    }

    public function form(Form $form): Form
    {
        $schemaByLocale = [];

        foreach (app_supported_locales() ?: [app_primary_locale()] as $locale) {
            $schemaByLocale[$locale] = [
                Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\TextInput::make("sales_address.{$locale}")
                            ->label(__('admin.contacts.sales_address')),
                        Forms\Components\TextInput::make("sales_map_url.{$locale}")
                            ->label(__('admin.contacts.sales_map_url'))
                            ->url(),
                        Forms\Components\TextInput::make("complex_address.{$locale}")
                            ->label(__('admin.contacts.complex_address')),
                        Forms\Components\TextInput::make("complex_map_url.{$locale}")
                            ->label(__('admin.contacts.complex_map_url'))
                            ->url(),
                    ]),
                Forms\Components\Repeater::make("work_schedule.{$locale}")
                    ->label(__('admin.contacts.work_schedule'))
                    ->default([])
                    ->collapsible()
                    ->addActionLabel(__('admin.contacts.work_schedule_add'))
                    ->itemLabel(fn (array $state): ?string => $state['row_text'] ?? null)
                    ->schema([
                        Forms\Components\TextInput::make('row_text')
                            ->label(__('admin.contacts.work_schedule_row'))
                            ->placeholder(__('admin.contacts.work_schedule_placeholder')),
                    ])
                    ->columnSpanFull(),
            ];
        }

        return $form
            ->model($this->contact ?? Contact::class)
            ->schema([
                Forms\Components\Section::make(__('admin.contacts.section_title'))
                    ->schema([
                        Forms\Components\TagsInput::make('phones')
                            ->label(__('admin.settings.fields.phones')),
                        Forms\Components\TagsInput::make('emails')
                            ->label(__('admin.settings.fields.emails')),
                        TranslatableTabs::make($schemaByLocale),
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('office_latitude')
                                    ->label(__('admin.contacts.office_latitude'))
                                    ->helperText(__('admin.contacts.office_coordinates_help'))
                                    ->numeric(),
                                Forms\Components\TextInput::make('office_longitude')
                                    ->label(__('admin.contacts.office_longitude'))
                                    ->numeric(),
                            ]),
                        // Та сама мітка офісу рендериться і на спільній мапі
                        // проєктів, і на мапі кожного окремого проєкту — тож
                        // фото одне на весь сайт, не прив'язане до проєкту.
                        // Без фото мітка лишається брендовим знаком замість
                        // img (див. projectsMap.js).
                        MediaUploadFactory::make('office_photo', MediaCollections::CONTACT_OFFICE_PHOTO, __('admin.contacts.office_photo'))
                            ->helperText(__('admin.contacts.office_photo_help')),
                        Forms\Components\Repeater::make('social_links')
                            ->label(__('admin.contacts.social_links'))
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label(__('admin.settings.fields.social_name'))
                                    ->required(),
                                Forms\Components\TextInput::make('url')
                                    ->label(__('admin.settings.fields.social_url'))
                                    ->url()
                                    ->required(),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $this->form->model($this->contact);

        $state = $this->prepareFormState($this->form->getState());
        $state['phones'] = collect((array) ($state['phones'] ?? []))
            ->map(fn ($phone) => trim((string) $phone))
            ->filter()
            ->values()
            ->all();
        $state['emails'] = collect((array) ($state['emails'] ?? []))
            ->map(fn ($email) => strtolower(trim((string) $email)))
            ->filter(fn (string $email) => filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->all();

        $state['social_links'] = collect((array) ($state['social_links'] ?? []))
            ->map(function ($row): array {
                $row = is_array($row) ? $row : [];

                return [
                    'name' => trim((string) ($row['name'] ?? '')),
                    'url' => trim((string) ($row['url'] ?? '')),
                ];
            })
            ->filter(fn (array $row): bool => $row['name'] !== '' && $row['url'] !== '')
            ->values()
            ->all();

        $this->contact->update($state);
        $this->contact->refresh();
        $this->form->model($this->contact)->fill($this->prepareFormState($this->contact->toArray()));
        $this->form->model($this->contact)->loadStateFromRelationships(andHydrate: true);

        Notification::make()
            ->title(__('admin.contacts.saved'))
            ->body(__('admin.shared.saved_body'))
            ->success()
            ->duration(6000)
            ->send();
    }

    protected function prepareFormState(array $state): array
    {
        $locales = app_supported_locales() ?: [app_primary_locale()];
        $primaryLocale = app_primary_locale();

        foreach (['sales_address', 'sales_map_url', 'complex_address', 'complex_map_url'] as $field) {
            $state[$field] = $this->normalizeLocalizedTextField($state[$field] ?? [], $locales, $primaryLocale);
        }

        $state['work_schedule'] = $this->normalizeLocalizedRowsField($state['work_schedule'] ?? [], $locales, $primaryLocale);

        return $state;
    }

    protected function normalizeLocalizedTextField(mixed $value, array $locales, string $primaryLocale): array
    {
        $value = is_array($value) ? $value : [];
        $primaryValue = trim((string) ($value[$primaryLocale] ?? ''));
        $normalized = [];

        foreach ($locales as $locale) {
            $text = trim((string) ($value[$locale] ?? ''));

            if ($text === '' && $primaryValue !== '' && $locale !== $primaryLocale) {
                $text = $primaryValue;
            }

            $normalized[$locale] = $text !== '' ? $text : null;
        }

        return $normalized;
    }

    protected function normalizeLocalizedRowsField(mixed $value, array $locales, string $primaryLocale): array
    {
        $value = is_array($value) ? $value : [];
        $primaryRows = $this->normalizeWorkScheduleRows($value[$primaryLocale] ?? []);
        $normalized = [];

        foreach ($locales as $locale) {
            $rows = $this->normalizeWorkScheduleRows($value[$locale] ?? []);

            if ($rows === [] && $primaryRows !== [] && $locale !== $primaryLocale) {
                $rows = $primaryRows;
            }

            $normalized[$locale] = $rows;
        }

        return $normalized;
    }

    protected function normalizeWorkScheduleRows(mixed $value): array
    {
        $rows = [];

        foreach ((array) $value as $row) {
            $row = is_array($row) ? $row : [];
            $text = trim((string) ($row['row_text'] ?? ''));

            if ($text === '') {
                continue;
            }

            $rows[] = [
                'row_text' => $text,
            ];
        }

        return $rows;
    }
}
