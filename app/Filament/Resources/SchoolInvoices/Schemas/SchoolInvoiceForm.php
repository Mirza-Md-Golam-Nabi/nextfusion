<?php

namespace App\Filament\Resources\SchoolInvoices\Schemas;

use App\Enums\InvoiceItemType;
use App\Models\InvoiceSignature;
use App\Models\School;
use App\Models\SchoolInvoice;
use App\Services\Invoice\CreateMonthlyInvoiceService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class SchoolInvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Invoice')
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 4])
                    ->schema([
                        Select::make('school_id')
                            ->label('School')
                            ->relationship('school', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->columnSpan(['default' => 1, 'sm' => 2])
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                $school = $state ? School::find($state) : null;

                                if ($school !== null) {
                                    foreach (CreateMonthlyInvoiceService::billToFor($school) as $field => $value) {
                                        $set($field, $value);
                                    }
                                }

                                self::syncHeadcountFeeItems($get, $set);
                            }),

                        self::monthSelect('billing_month')
                            ->label('Billing month')
                            ->requiredWith('billing_year')
                            ->helperText('খালি রাখলে শুধু অন্য বিলের ইনভয়েস হবে।')
                            ->live()
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::syncHeadcountFeeItems($get, $set)),

                        self::yearSelect('billing_year')
                            ->label('Billing year')
                            ->requiredWith('billing_month')
                            ->live()
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::syncHeadcountFeeItems($get, $set)),

                        ...self::dateFields(),

                        self::signatureField()
                            ->columnSpan(['default' => 1, 'sm' => 2]),
                    ]),

                self::billToSection(
                    description: 'স্কুল বাছাই করলে স্কুলের বিলিং তথ্য থেকে বসে যায়। এখানে বদলালে শুধু এই ইনভয়েসে বদলাবে।',
                    nameLabel: 'School name',
                ),

                self::itemsSection(
                    description: 'মাসের student, teacher ও staff ফি নিজে থেকে আসে - দরকার হলে সংখ্যা বা দাম বদলান। অন্য যেকোনো বিল (setup, SMS, hosting…) "Add item" দিয়ে যোগ করুন।',
                    typeOptions: InvoiceItemType::class,
                ),

                self::notesAndSummary(),
            ]);
    }

    /**
     * The month to bill, starting on last month - schools are billed after
     * the month ends.
     */
    public static function monthSelect(string $name): Select
    {
        return Select::make($name)
            ->options(collect(range(1, 12))->mapWithKeys(fn (int $month): array => [$month => Carbon::create(2000, $month)->format('F')]))
            ->default(now()->subMonthNoOverflow()->month);
    }

    /**
     * The year last month was in, with a few around it to choose from.
     */
    public static function yearSelect(string $name): Select
    {
        return Select::make($name)
            ->options(collect(range(now()->year + 1, now()->year - 3))->mapWithKeys(fn (int $year): array => [$year => (string) $year]))
            ->default(now()->subMonthNoOverflow()->year);
    }

    /**
     * Issue and due date, defaulting to today and the usual payment window.
     *
     * @return array<int, DatePicker>
     */
    public static function dateFields(): array
    {
        return [
            DatePicker::make('issue_date')
                ->label('Issue date')
                ->default(fn (): string => CreateMonthlyInvoiceService::defaultDates()['issue_date'])
                ->required()
                ->native(false)
                ->displayFormat('d M Y'),

            DatePicker::make('due_date')
                ->label('Due date')
                ->default(fn (): string => CreateMonthlyInvoiceService::defaultDates()['due_date'])
                ->required()
                ->afterOrEqual('issue_date')
                ->native(false)
                ->displayFormat('d M Y'),
        ];
    }

    /**
     * Whose signature is printed. Starts on the default one; left empty, the
     * invoice prints a blank line to sign by hand.
     */
    public static function signatureField(): Select
    {
        return Select::make('invoice_signature_id')
            ->label('Authorized signature')
            ->options(fn (?SchoolInvoice $record): array => InvoiceSignature::options($record?->invoice_signature_id))
            ->default(fn (): ?int => InvoiceSignature::defaultId())
            ->placeholder('No signature - sign by hand')
            ->native(false)
            ->helperText('ইনভয়েসের নিচে এই সিগনেচার, নাম ও পদবি ছাপা হবে। নতুন সিগনেচার যোগ করতে: Settings → Authorized signatures।');
    }

    /**
     * The span a custom invoice bills for — e.g. one month of a server or one
     * year of a domain. Optional; printed as the invoice's billing period.
     *
     * @return array<int, DatePicker>
     */
    public static function billingPeriodFields(): array
    {
        return [
            DatePicker::make('period_start')
                ->label('Billing period from')
                ->helperText('কোন সময়ের বিল - যেমন সার্ভারের মাসিক বিলে মাসের প্রথম দিন। না লাগলে খালি রাখুন।')
                ->requiredWith('period_end')
                ->native(false)
                ->displayFormat('d M Y'),

            DatePicker::make('period_end')
                ->label('Billing period to')
                ->helperText('মাসিক বিলে মাসের শেষ দিন, বাৎসরিক বিলে বছরের শেষ দিন।')
                ->requiredWith('period_start')
                ->afterOrEqual('period_start')
                ->native(false)
                ->displayFormat('d M Y'),
        ];
    }

    /**
     * Who the invoice is addressed to — kept on the invoice itself, so later
     * changes elsewhere never alter a sent invoice.
     */
    public static function billToSection(string $description, string $nameLabel): Section
    {
        return Section::make('Bill to')
            ->description($description)
            ->columnSpanFull()
            ->collapsible()
            ->columns(['default' => 1, 'md' => 2])
            ->schema([
                TextInput::make('bill_to_name')
                    ->label($nameLabel)
                    ->required()
                    ->maxLength(255),
                TextInput::make('bill_to_contact_person')
                    ->label('Attention (contact person)')
                    ->maxLength(255),
                TextInput::make('bill_to_phone')
                    ->label('Phone')
                    ->tel()
                    ->maxLength(30),
                TextInput::make('bill_to_email')
                    ->label('Email')
                    ->email()
                    ->maxLength(255),
                Textarea::make('bill_to_address')
                    ->label('Address')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    /**
     * The invoice lines: type, description, quantity × unit price.
     *
     * @param  class-string<InvoiceItemType>|array<string, string>  $typeOptions
     */
    public static function itemsSection(string $description, string|array $typeOptions, string $unitPlaceholder = 'যেমন: student, মাস'): Section
    {
        return Section::make('Items')
            ->description($description)
            ->columnSpanFull()
            ->schema([
                Repeater::make('items')
                    ->relationship()
                    ->hiddenLabel()
                    ->orderColumn('sort')
                    ->minItems(1)
                    ->required()
                    ->addActionLabel('Add item')
                    ->live()
                    ->columns(['default' => 2, 'md' => 12])
                    ->itemLabel(fn (array $state): string => filled($state['description'] ?? null) ? Str::limit($state['description'], 70) : 'New item')
                    ->schema([
                        Select::make('type')
                            ->options($typeOptions)
                            ->default(InvoiceItemType::Other->value)
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set, InvoiceItemType|string|null $state): void {
                                $type = $state instanceof InvoiceItemType ? $state : InvoiceItemType::tryFrom((string) $state);
                                $set('unit', $type?->defaultUnit());
                            })
                            ->columnSpan(['default' => 2, 'md' => 3]),

                        TextInput::make('description')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(['default' => 2, 'md' => 9]),

                        TextInput::make('quantity')
                            ->numeric()
                            ->required()
                            ->minValue(0.01)
                            ->default(1)
                            ->live(onBlur: true)
                            ->columnSpan(['default' => 1, 'md' => 2]),

                        TextInput::make('unit')
                            ->placeholder($unitPlaceholder)
                            ->maxLength(20)
                            ->columnSpan(['default' => 1, 'md' => 2]),

                        TextInput::make('unit_price')
                            ->label('Unit price (৳)')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->live(onBlur: true)
                            ->columnSpan(['default' => 1, 'md' => 4]),

                        TextEntry::make('line_amount')
                            ->label('Amount')
                            ->state(fn (Get $get): string => SchoolInvoice::money(
                                SchoolInvoice::fromPaisa(SchoolInvoice::lineAmountPaisa($get('quantity'), $get('unit_price'))),
                            ))
                            ->weight(FontWeight::Bold)
                            ->columnSpan(['default' => 1, 'md' => 4]),
                    ]),
            ]);
    }

    /**
     * Notes printed under the invoice, and the live VAT / discount / total.
     */
    public static function notesAndSummary(): Grid
    {
        return Grid::make(['default' => 1, 'lg' => 2])
            ->columnSpanFull()
            ->schema([
                Section::make('Notes')
                    ->schema([
                        Textarea::make('notes')
                            ->hiddenLabel()
                            ->helperText('ইনভয়েসের নিচে ছাপা হবে।')
                            ->rows(5),
                    ]),

                Section::make('Summary')
                    ->columns(2)
                    ->schema([
                        TextInput::make('vat_percent')
                            ->label('VAT (%)')
                            ->helperText('Subtotal-এর উপর বসবে।')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->default(0)
                            ->live(onBlur: true),

                        TextInput::make('discount_amount')
                            ->label('Discount (৳)')
                            ->helperText('Subtotal + VAT থেকে বাদ যাবে।')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->live(onBlur: true),

                        self::summaryEntry('summary_subtotal', 'Subtotal', 'subtotal'),
                        self::summaryEntry('summary_vat', 'VAT', 'vat'),
                        self::summaryEntry('summary_subtotal_with_vat', 'Subtotal + VAT', 'subtotal_with_vat'),
                        self::summaryEntry('summary_discount', 'Discount', 'discount'),
                        self::summaryEntry('summary_total', 'Total payable', 'total')
                            ->size(TextSize::Large)
                            ->color('primary'),
                    ]),
            ]);
    }

    private static function summaryEntry(string $name, string $label, string $key): TextEntry
    {
        return TextEntry::make($name)
            ->label($label)
            ->weight(FontWeight::Bold)
            ->state(fn (Get $get): string => SchoolInvoice::money(SchoolInvoice::fromPaisa(self::liveTotals($get)[$key])));
    }

    /**
     * The same arithmetic the model saves with, run on the unsaved form state.
     *
     * @return array{subtotal: int, vat: int, subtotal_with_vat: int, discount: int, total: int}
     */
    private static function liveTotals(Get $get): array
    {
        $subtotalPaisa = collect($get('items') ?? [])
            ->sum(fn (array $item): int => SchoolInvoice::lineAmountPaisa($item['quantity'] ?? 0, $item['unit_price'] ?? 0));

        return SchoolInvoice::calculateTotals($subtotalPaisa, $get('discount_amount'), $get('vat_percent'));
    }

    /**
     * Puts the chosen month's per-head lines at the top of the items — the
     * school's reported student, teacher and staff counts, each times its
     * per-student rate — replacing any such lines already there. A count of 0
     * leaves its line out; an unknown count leaves the quantity blank to fill.
     */
    private static function syncHeadcountFeeItems(Get $get, Set $set): void
    {
        $school = filled($get('school_id')) ? School::find($get('school_id')) : null;
        $year = (int) $get('billing_year');
        $month = (int) $get('billing_month');

        if ($school === null || $year === 0 || $month === 0) {
            return;
        }

        $monthLabel = CreateMonthlyInvoiceService::monthLabel($year, $month);
        $report = $school->reportFor($year, $month);

        if ($report === null) {
            Notification::make()
                ->title("{$school->name} {$monthLabel}-এর student, teacher ও staff সংখ্যা পাঠায়নি")
                ->body('Student, Teacher ও Staff ফি-র লাইনে সংখ্যা নিজে লিখে দিন, অথবা যে লাইন লাগবে না সেটা মুছে দিন।')
                ->warning()
                ->send();
        } elseif ($report->total_teachers === null || $report->total_staff === null) {
            Notification::make()
                ->title("{$school->name} {$monthLabel}-এর teacher/staff সংখ্যা পাঠায়নি")
                ->body('স্কুলের সফটওয়্যার সম্ভবত পুরনো ভার্সনে আছে। Teacher/Staff ফি-র লাইনে সংখ্যা নিজে লিখুন, অথবা লাইনটা মুছে দিন।')
                ->warning()
                ->send();
        }

        if ($school->rate_per_student === null) {
            Notification::make()
                ->title("{$school->name}-এর প্রতি student চার্জ ঠিক করা নেই")
                ->body('School Management পেজে "Charge per student" বসান, অথবা এখানে unit price লিখুন।')
                ->warning()
                ->send();
        }

        $headcountItems = collect(CreateMonthlyInvoiceService::reportedHeadcounts($report))
            ->reject(fn (?int $count, string $type): bool => $type !== InvoiceItemType::StudentFee->value && $count === 0)
            ->mapWithKeys(function (?int $count, string $type) use ($year, $month, $school): array {
                $item = CreateMonthlyInvoiceService::headcountFeeItem(InvoiceItemType::from($type), $year, $month, $count, (string) ($school->rate_per_student ?? 0));
                $item['type'] = $type;

                return [(string) Str::uuid() => $item];
            });

        $otherItems = collect($get('items') ?? [])
            ->reject(fn (array $item): bool => self::isHeadcountFee($item))
            ->reject(fn (array $item): bool => blank($item['description'] ?? null) && blank($item['unit_price'] ?? null));

        $set('items', [...$headcountItems->all(), ...$otherItems->all()]);
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private static function isHeadcountFee(array $item): bool
    {
        $type = $item['type'] ?? null;

        return ($type instanceof InvoiceItemType ? $type : InvoiceItemType::tryFrom((string) $type))?->isHeadcountFee() ?? false;
    }
}
