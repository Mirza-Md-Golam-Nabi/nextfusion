<?php

namespace App\Filament\Resources\SchoolFaqs\Pages;

use App\Filament\Resources\SchoolFaqs\SchoolFaqResource;
use App\Filament\Resources\Schools\Actions\PushToAllSchoolsAction;
use App\Models\School;
use App\Services\School\PushSchoolFaqsService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Throwable;

class ManageSchoolFaqs extends ManageRecords
{
    protected static string $resource = SchoolFaqResource::class;

    public function getSubheading(): ?string
    {
        return 'এখানে লেখা প্রশ্ন-উত্তর save করলেই সব স্কুলে চলে যায়। কোনো স্কুলে না পৌঁছালে "Sync to schools" চাপুন।';
    }

    protected function getHeaderActions(): array
    {
        return [
            PushToAllSchoolsAction::make(
                what: 'FAQ',
                warning: 'প্রতিটা active স্কুলের FAQ হুবহু এই তালিকার মতো হয়ে যাবে - এখানে নেই বা বন্ধ (In schools = না) এমন প্রশ্ন স্কুল থেকেও মুছে যাবে।',
                push: fn (School $school): int => app(PushSchoolFaqsService::class)->handle($school),
                describeFailure: fn (Throwable $exception): string => PushSchoolFaqsService::describeFailure($exception),
                retryLabel: 'Send FAQ',
            )->label('Sync to schools'),
            CreateAction::make()
                ->modalWidth('2xl'),
        ];
    }
}
