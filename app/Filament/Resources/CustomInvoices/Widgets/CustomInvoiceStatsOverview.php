<?php

namespace App\Filament\Resources\CustomInvoices\Widgets;

use App\Filament\Resources\CustomInvoices\CustomInvoiceResource;
use App\Filament\Resources\SchoolInvoices\Widgets\InvoiceStatsOverview;
use App\Models\SchoolInvoice;
use Illuminate\Database\Eloquent\Builder;

/**
 * Outstanding, overdue, collected and drafts — counting custom invoices only.
 */
class CustomInvoiceStatsOverview extends InvoiceStatsOverview
{
    /**
     * @return Builder<SchoolInvoice>
     */
    protected function invoices(): Builder
    {
        return SchoolInvoice::query()->custom();
    }

    protected static function resource(): string
    {
        return CustomInvoiceResource::class;
    }
}
