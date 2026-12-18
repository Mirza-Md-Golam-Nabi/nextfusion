<?php

namespace App\Filament\Resources\SchoolInvoices;

use App\Filament\Resources\SchoolInvoices\Pages\CreateSchoolInvoice;
use App\Filament\Resources\SchoolInvoices\Pages\EditSchoolInvoice;
use App\Filament\Resources\SchoolInvoices\Pages\ListSchoolInvoices;
use App\Filament\Resources\SchoolInvoices\Pages\ViewSchoolInvoice;
use App\Filament\Resources\SchoolInvoices\RelationManagers\PaymentsRelationManager;
use App\Filament\Resources\SchoolInvoices\Schemas\SchoolInvoiceForm;
use App\Filament\Resources\SchoolInvoices\Schemas\SchoolInvoiceInfolist;
use App\Filament\Resources\SchoolInvoices\Tables\SchoolInvoicesTable;
use App\Models\SchoolInvoice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class SchoolInvoiceResource extends Resource
{
    protected static ?string $model = SchoolInvoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCurrencyBangladeshi;

    protected static string|UnitEnum|null $navigationGroup = 'Software';

    protected static ?string $navigationLabel = 'School Invoices';

    protected static ?string $modelLabel = 'invoice';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'school-invoices';

    protected static ?string $recordTitleAttribute = 'display_number';

    public static function form(Schema $schema): Schema
    {
        return SchoolInvoiceForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SchoolInvoiceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SchoolInvoicesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            PaymentsRelationManager::class,
        ];
    }

    /**
     * An issued invoice is an official document — it is frozen, and a wrong
     * one is cancelled instead.
     */
    public static function getEditAuthorizationResponse(Model $record): Response
    {
        if (! $record->isDraft()) {
            return Response::deny('Issued invoices cannot be edited. Cancel it and create a new one.');
        }

        return parent::getEditAuthorizationResponse($record);
    }

    /**
     * Only drafts can be deleted, so issued numbers never disappear.
     */
    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        if (! $record->isDraft()) {
            return Response::deny('Issued invoices cannot be deleted. Cancel it instead.');
        }

        return parent::getDeleteAuthorizationResponse($record);
    }

    /**
     * Only invoices billed to a school — custom invoices have their own menu.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->forSchools();
    }

    public static function getNavigationBadge(): ?string
    {
        $overdue = static::getEloquentQuery()->overdue()->count();

        return $overdue > 0 ? (string) $overdue : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Overdue invoices';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSchoolInvoices::route('/'),
            'create' => CreateSchoolInvoice::route('/create'),
            'view' => ViewSchoolInvoice::route('/{record}'),
            'edit' => EditSchoolInvoice::route('/{record}/edit'),
        ];
    }
}
