<?php

namespace App\Services\Invoice;

use App\Models\School;
use RuntimeException;

/**
 * Drafts the month's invoice for every active school in one go. Schools that
 * cannot be billed yet are skipped with the reason, never half-billed.
 */
class GenerateMonthlyInvoicesService
{
    public function __construct(private CreateMonthlyInvoiceService $createMonthlyInvoice) {}

    /**
     * @return array{created: int, skipped: list<string>}
     */
    public function handle(int $year, int $month, ?int $signatureId = null): array
    {
        $created = 0;
        $skipped = [];

        School::query()->active()->orderBy('name')->each(function (School $school) use ($year, $month, $signatureId, &$created, &$skipped): void {
            try {
                $this->createMonthlyInvoice->handle($school, $year, $month, $signatureId);
                $created++;
            } catch (RuntimeException $exception) {
                $skipped[] = $exception->getMessage();
            }
        });

        return ['created' => $created, 'skipped' => $skipped];
    }
}
