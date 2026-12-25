<?php

namespace App\Filament\Resources\CustomInvoices\Schemas;

use App\Enums\InvoiceItemType;
use App\Filament\Resources\SchoolInvoices\Schemas\SchoolInvoiceForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * An invoice to any client: who it is for, the dates and billing period, any
 * lines, VAT and discount. No school, no billing month and no per-head fees.
 */
class CustomInvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Invoice')
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        ...SchoolInvoiceForm::dateFields(),
                        ...SchoolInvoiceForm::billingPeriodFields(),
                        SchoolInvoiceForm::signatureField(),
                    ]),

                SchoolInvoiceForm::billToSection(
                    description: 'যার নামে বিল হবে - ব্যক্তি, প্রতিষ্ঠান বা কোম্পানি। এই তথ্যই ইনভয়েসে ছাপা হবে।',
                    nameLabel: 'Client name',
                ),

                SchoolInvoiceForm::itemsSection(
                    description: 'যেকোনো কাজ, পণ্য বা সেবার বিল - প্রতিটা লাইনে বিবরণ, পরিমাণ ও দাম লিখুন। আরও লাইন "Add item" দিয়ে যোগ করুন।',
                    typeOptions: InvoiceItemType::otherBillOptions(),
                    unitPlaceholder: 'যেমন: pcs, মাস, ঘণ্টা',
                ),

                SchoolInvoiceForm::notesAndSummary(),
            ]);
    }
}
