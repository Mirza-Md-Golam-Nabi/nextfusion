<?php

namespace App\Filament\Resources\CustomInvoices\Pages;

use App\Filament\Resources\CustomInvoices\CustomInvoiceResource;
use App\Filament\Resources\CustomInvoices\Widgets\CustomInvoiceStatsOverview;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCustomInvoices extends ListRecords
{
    protected static string $resource = CustomInvoiceResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            CustomInvoiceStatsOverview::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('New custom invoice'),
        ];
    }
}
