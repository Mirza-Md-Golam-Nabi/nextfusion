<?php

namespace App\Filament\Resources\SchoolInvoices\Pages;

use App\Filament\Resources\SchoolInvoices\Actions\GenerateMonthlyInvoicesAction;
use App\Filament\Resources\SchoolInvoices\SchoolInvoiceResource;
use App\Filament\Resources\SchoolInvoices\Widgets\InvoiceStatsOverview;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSchoolInvoices extends ListRecords
{
    protected static string $resource = SchoolInvoiceResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            InvoiceStatsOverview::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            GenerateMonthlyInvoicesAction::make(),
            CreateAction::make()
                ->label('New invoice'),
        ];
    }
}
