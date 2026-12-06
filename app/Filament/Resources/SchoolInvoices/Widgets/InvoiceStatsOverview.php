<?php

namespace App\Filament\Resources\SchoolInvoices\Widgets;

use App\Enums\InvoiceStatus;
use App\Filament\Resources\SchoolInvoices\SchoolInvoiceResource;
use App\Models\SchoolInvoice;
use App\Models\SchoolInvoicePayment;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class InvoiceStatsOverview extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $outstanding = SchoolInvoice::query()->outstanding()->selectRaw('COALESCE(SUM(total - amount_paid), 0) as due, COUNT(*) as invoices')->first();
        $overdue = SchoolInvoice::query()->overdue()->selectRaw('COALESCE(SUM(total - amount_paid), 0) as due, COUNT(*) as invoices')->first();
        $collectedThisMonth = SchoolInvoicePayment::query()
            ->whereBetween('paid_on', [today()->startOfMonth(), today()->endOfMonth()])
            ->sum('amount');
        $drafts = SchoolInvoice::query()->where('status', InvoiceStatus::Draft)->count();

        return [
            Stat::make('Outstanding', SchoolInvoice::money($outstanding->due))
                ->description("{$outstanding->invoices}টা ইনভয়েসে বকেয়া")
                ->color('warning'),

            Stat::make('Overdue', SchoolInvoice::money($overdue->due))
                ->description("{$overdue->invoices}টা ইনভয়েসের তারিখ পেরিয়ে গেছে")
                ->color($overdue->invoices > 0 ? 'danger' : 'gray')
                ->url(SchoolInvoiceResource::getUrl('index', ['filters' => ['overdue' => ['isActive' => true]]])),

            Stat::make('Collected this month', SchoolInvoice::money($collectedThisMonth))
                ->description(today()->format('F Y'))
                ->color('success'),

            Stat::make('Drafts', number_format($drafts))
                ->description('Issue করা বাকি')
                ->color('gray')
                ->url(SchoolInvoiceResource::getUrl('index', ['filters' => ['status' => ['values' => [InvoiceStatus::Draft->value]]]])),
        ];
    }
}
