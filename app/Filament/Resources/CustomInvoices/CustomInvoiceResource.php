<?php

namespace App\Filament\Resources\CustomInvoices;

use App\Filament\Resources\CustomInvoices\Pages\CreateCustomInvoice;
use App\Filament\Resources\CustomInvoices\Pages\EditCustomInvoice;
use App\Filament\Resources\CustomInvoices\Pages\ListCustomInvoices;
use App\Filament\Resources\CustomInvoices\Pages\ViewCustomInvoice;
use App\Filament\Resources\CustomInvoices\Schemas\CustomInvoiceForm;
use App\Filament\Resources\CustomInvoices\Tables\CustomInvoicesTable;
use App\Filament\Resources\SchoolInvoices\SchoolInvoiceResource;
use App\Models\SchoolInvoice;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Invoices to any client that is not a school — a shop, a company, a one-off
 * job. They are school invoices with no school: same number series, issuing,
 * payments, cancelling and printout; only the form and list differ.
 */
class CustomInvoiceResource extends SchoolInvoiceResource
{
    protected static ?string $model = SchoolInvoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Custom Invoices';

    protected static ?string $modelLabel = 'custom invoice';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'custom-invoices';

    public static function form(Schema $schema): Schema
    {
        return CustomInvoiceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CustomInvoicesTable::configure($table);
    }

    /**
     * Only invoices with no school.
     */
    public static function getEloquentQuery(): Builder
    {
        return SchoolInvoice::query()->custom();
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Overdue custom invoices';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomInvoices::route('/'),
            'create' => CreateCustomInvoice::route('/create'),
            'view' => ViewCustomInvoice::route('/{record}'),
            'edit' => EditCustomInvoice::route('/{record}/edit'),
        ];
    }
}
