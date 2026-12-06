<?php

namespace App\Filament\Resources\SchoolInvoices\Actions;

use App\Services\Invoice\GenerateMonthlyInvoicesService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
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
            ->fillForm(fn (): array => [
                'month' => now()->subMonthNoOverflow()->month,
                'year' => now()->subMonthNoOverflow()->year,
            ])
            ->schema([
                Grid::make(2)
                    ->schema([
                        Select::make('month')
                            ->options(collect(range(1, 12))->mapWithKeys(fn (int $month): array => [$month => Carbon::create(2000, $month)->format('F')]))
                            ->required(),
                        Select::make('year')
                            ->options(collect(range(now()->year + 1, now()->year - 3))->mapWithKeys(fn (int $year): array => [$year => (string) $year]))
                            ->required(),
                    ]),
            ])
            ->modalSubmitActionLabel('Generate drafts')
            ->action(function (array $data): void {
                $result = app(GenerateMonthlyInvoicesService::class)->handle((int) $data['year'], (int) $data['month']);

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
