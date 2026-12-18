<?php

namespace App\Jobs;

use App\Models\School;
use App\Services\School\PushSchoolFaqsService;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends the current FAQ list to every active school after any FAQ is saved
 * or deleted. Only one waits in the queue at a time - it reads the list when
 * it runs, so several quick edits go out in one push. A school that can't
 * be reached is logged and skipped; "Sync to schools" or the school page's
 * "Send FAQ" retries it.
 */
class PushSchoolFaqsToAllSchools implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->afterCommit();
    }

    public function handle(PushSchoolFaqsService $pushFaqs): void
    {
        $schools = School::query()->active()->whereNotNull('base_url')->where('base_url', '!=', '')->orderBy('name')->get();

        foreach ($schools as $school) {
            try {
                $pushFaqs->handle($school);
            } catch (Throwable $exception) {
                Log::warning("FAQ could not be sent to {$school->name}: ".PushSchoolFaqsService::describeFailure($exception), [
                    'school_id' => $school->id,
                    'exception' => $exception,
                ]);
            }
        }
    }
}
