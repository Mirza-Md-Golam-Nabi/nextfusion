<?php

namespace App\Filament\Resources\Schools\Schemas;

use App\Models\School;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;

class SchoolForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('School')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('school_code')
                            ->label('School ID')
                            ->helperText('স্কুলের .env-এর CENTRAL_SCHOOL_ID। খালি রাখলে নিজে থেকে তৈরি হবে। স্কুলে বসানোর পর বদলালে স্কুলের .env-ও বদলাতে হবে।')
                            ->maxLength(40)
                            ->regex('/^[A-Za-z0-9_-]+$/')
                            ->unique(ignoreRecord: true),

                        TextInput::make('base_url')
                            ->label('School Site URL')
                            ->helperText('স্কুলের সফটওয়্যারের ঠিকানা, যেমন https://school.example.com — "Fetch Now" দিয়ে সংখ্যা আনতে এটা লাগে।')
                            ->url()
                            ->maxLength(255),

                        Toggle::make('is_active')
                            ->label('Active')
                            ->helperText('বন্ধ করলে এই স্কুলের পাঠানো রিপোর্ট আর গ্রহণ করা হবে না।')
                            ->default(true)
                            ->inline(false),
                    ]),

                Section::make('SMS')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('sms_rate_per_sms')
                            ->label('Charge per SMS (৳)')
                            ->helperText('স্কুল প্রতি SMS-এ তার ব্যালেন্স থেকে এই টাকা কাটবে। Save করলেই স্কুলের সার্ভারে চলে যায় — স্কুলের admin এটা বদলাতে পারে না।')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->step(0.0001),
                    ]),

                Section::make('Billing')
                    ->description('মাসিক ইনভয়েস এখান থেকে হিসাব হয়: ওই মাসের student সংখ্যা × প্রতি student চার্জ। নিচের তথ্য ইনভয়েসের "Bill To"-তে ছাপা হবে।')
                    ->columns(['default' => 1, 'md' => 2])
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('rate_per_student')
                            ->label('Charge per student (৳ / month)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100000)
                            ->step(0.01),

                        TextInput::make('billing_contact_person')
                            ->label('Contact person')
                            ->placeholder('যেমন: প্রধান শিক্ষক')
                            ->maxLength(255),

                        TextInput::make('billing_phone')
                            ->label('Billing phone')
                            ->tel()
                            ->maxLength(30),

                        TextInput::make('billing_email')
                            ->label('Billing email')
                            ->email()
                            ->maxLength(255),

                        Textarea::make('billing_address')
                            ->label('Billing address')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('স্কুলের .env ফাইলে যা বসবে')
                    ->description('নিচের তিনটা মান এই স্কুলের সার্ভারের .env ফাইলে বসান। Secret কাউকে দেবেন না — এটা দিয়েই স্কুলের রিপোর্ট যাচাই হয়।')
                    ->columnSpanFull()
                    ->visibleOn('edit')
                    ->schema(array_map(
                        fn (string $key): TextEntry => TextEntry::make($key)
                            ->label($key)
                            ->state(fn (?School $record): ?string => $record?->envValues()[$key])
                            ->fontFamily('mono')
                            ->copyable()
                            ->copyableState(fn (?School $record): string => $key.'='.($record?->envValues()[$key] ?? ''))
                            ->copyMessage("{$key} লাইনটা কপি হয়েছে")
                            ->icon(Heroicon::OutlinedClipboardDocument)
                            ->iconPosition(IconPosition::After)
                            ->iconColor('primary')
                            ->tooltip('কপি করুন'),
                        ['CENTRAL_URL', 'CENTRAL_SCHOOL_ID', 'CENTRAL_SECRET'],
                    )),
            ]);
    }
}
