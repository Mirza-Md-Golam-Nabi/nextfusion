<?php

namespace App\Filament\Pages;

use App\Models\SchoolInvoice;
use App\Models\Setting;
use App\Services\Invoice\CreateMonthlyInvoiceService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Site-wide contact information and social links shown in the website header, footer and contact page.
 *
 * @property-read Schema $form
 */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Site settings';

    protected static ?string $title = 'Site settings';

    /**
     * Keys managed by this page. Translatable values (tagline, address, office hours) are stored per locale.
     *
     * @var list<string>
     */
    private const KEYS = [
        'site_tagline', 'contact_email', 'contact_phone', 'whatsapp_number', 'address', 'office_hours',
        'facebook_url', 'youtube_url', 'linkedin_url', 'map_embed_url',
        'invoice_company_name', 'invoice_company_address', 'invoice_bin', 'invoice_number_prefix', 'invoice_due_days',
        'invoice_vat_percent', 'invoice_payment_instructions', 'invoice_default_notes', 'invoice_signatory_name', 'invoice_signatory_title',
    ];

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(collect(self::KEYS)->mapWithKeys(fn (string $key): array => [$key => Setting::get($key)])->all());
    }

    public function form(Schema $schema): Schema
    {
        $locales = config('app.supported_locales');

        $perLocale = fn (string $key, string $label): Grid => Grid::make(count($locales))
            ->schema(collect($locales)->map(
                fn (string $localeLabel, string $locale): TextInput => TextInput::make("{$key}.{$locale}")->label("{$label} ({$localeLabel})"),
            )->values()->all());

        return $schema
            ->statePath('data')
            ->components([
                Section::make('General')
                    ->schema([
                        $perLocale('site_tagline', 'Tagline'),
                    ]),
                Section::make('Contact information')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('contact_email')->label('Email')->email(),
                                TextInput::make('contact_phone')->label('Phone')->tel(),
                                TextInput::make('whatsapp_number')
                                    ->label('WhatsApp number')
                                    ->helperText('Country code without "+", e.g. 8801700000000'),
                            ]),
                        $perLocale('address', 'Address'),
                        $perLocale('office_hours', 'Office hours'),
                        TextInput::make('map_embed_url')
                            ->label('Google Maps embed URL')
                            ->url()
                            ->helperText('Google Maps → Share → Embed a map → copy only the src="…" link.'),
                    ]),
                Section::make('Social links')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('facebook_url')->label('Facebook')->url(),
                                TextInput::make('youtube_url')->label('YouTube')->url(),
                                TextInput::make('linkedin_url')->label('LinkedIn')->url(),
                            ]),
                    ]),
                Section::make('School invoices')
                    ->description('স্কুলকে পাঠানো ইনভয়েসের ওপরে ও নিচে যা ছাপা হবে। Phone ও email ওপরের Contact information থেকে নেওয়া হয়।')
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                TextInput::make('invoice_company_name')
                                    ->label('Company name on invoice')
                                    ->placeholder(config('app.name')),
                                TextInput::make('invoice_bin')
                                    ->label('BIN / Trade licence no.')
                                    ->helperText('দিলে ইনভয়েসের ওপরে দেখাবে।'),
                            ]),
                        Textarea::make('invoice_company_address')
                            ->label('Company address on invoice')
                            ->helperText('খালি রাখলে ওপরের Address (English) ব্যবহার হবে।')
                            ->rows(2),
                        Grid::make(['default' => 1, 'md' => 3])
                            ->schema([
                                TextInput::make('invoice_number_prefix')
                                    ->label('Invoice number prefix')
                                    ->placeholder(SchoolInvoice::DEFAULT_NUMBER_PREFIX)
                                    ->helperText('যেমন NF → NF-2026-0001')
                                    ->regex('/^[A-Za-z0-9]+$/')
                                    ->maxLength(10),
                                TextInput::make('invoice_due_days')
                                    ->label('Payment due in (days)')
                                    ->placeholder((string) CreateMonthlyInvoiceService::DEFAULT_DUE_DAYS)
                                    ->integer()
                                    ->minValue(0)
                                    ->maxValue(120),
                                TextInput::make('invoice_vat_percent')
                                    ->label('Default VAT (%)')
                                    ->placeholder('0')
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(100),
                            ]),
                        Textarea::make('invoice_payment_instructions')
                            ->label('Payment instructions')
                            ->helperText('ব্যাংক অ্যাকাউন্ট, bKash/Nagad নম্বর ইত্যাদি — প্রতিটা ইনভয়েসে ছাপা হবে।')
                            ->rows(4),
                        Textarea::make('invoice_default_notes')
                            ->label('Default notes for new invoices')
                            ->rows(2),
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                TextInput::make('invoice_signatory_name')
                                    ->label('Authorized signatory name'),
                                TextInput::make('invoice_signatory_title')
                                    ->label('Signatory designation')
                                    ->placeholder('Accounts Manager'),
                            ]),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Save settings')
                                ->submit('save')
                                ->keyBindings(['mod+s']),
                        ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        Setting::setMany($this->form->getState());

        Notification::make()
            ->title('Settings saved')
            ->success()
            ->send();
    }
}
