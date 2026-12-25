<?php

namespace App\Filament\Resources\SchoolInvoices\Actions;

use App\Filament\Resources\SchoolInvoices\Schemas\SchoolInvoiceForm;
use App\Services\Invoice\GenerateMonthlyInvoicesService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class GenerateMonthlyInvoicesAction
{
    /**
     * Drafts one month's student-fee invoice for every active school at once.
     * The drafts are reviewed (and other bills added) before issuing.
     */
    public static function make(): Action
    {
        return Action::make('generateMonthly')
            ->label('Generate monthly invoices')
            ->icon(Heroicon::OutlinedSparkles)
            ->color('gray')
            ->modalHeading('Generate monthly invoices')
            ->modalDescription('প্রতিটা active স্কুলের ওই মাসের student সংখ্যা × প্রতি student চার্জ দিয়ে Draft ইনভয়েস তৈরি হবে। যেসব স্কুলের ইনভয়েস আগেই আছে, রিপোর্ট আসেনি বা চার্জ ঠিক করা নেই — সেগুলো বাদ যাবে।')
            ->schema([
                Grid::make(2)
                    ->schema([
                        SchoolInvoiceForm::monthSelect('month')
                            ->required(),
                        SchoolInvoiceForm::yearSelect('year')
                            ->required(),
                    ]),
                SchoolInvoiceForm::signatureField()
                    ->helperText('সবগুলো ইনভয়েসে এই সিগনেচার বসবে। পরে কোনো Draft-এ আলাদা করে বদলানো যাবে।'),
            ])
            ->modalSubmitActionLabel('Generate drafts')
            ->action(function (array $data): void {
                $result = app(GenerateMonthlyInvoicesService::class)->handle(
                    (int) $data['year'],
                    (int) $data['month'],
                    filled($data['invoice_signature_id'] ?? null) ? (int) $data['invoice_signature_id'] : null,
                );

                $skipped = $result['skipped'];

                Notification::make()
                    ->title("{$result['created']}টা draft ইনভয়েস তৈরি হয়েছে")
                    ->body($skipped === [] ? null : 'বাদ গেছে '.count($skipped).'টা: '.Str::limit(implode(' ', $skipped), 600))
                    ->status($result['created'] > 0 ? 'success' : 'warning')
                    ->persistent($skipped !== [])
                    ->send();
            });
    }
}
