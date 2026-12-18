<?php

use App\Enums\SchoolFaqAudience;
use App\Filament\Resources\SchoolFaqs\Pages\ManageSchoolFaqs;
use App\Filament\Resources\Schools\Pages\EditSchool;
use App\Jobs\PushSchoolFaqsToAllSchools;
use App\Models\School;
use App\Models\SchoolFaq;
use App\Models\User;
use App\Services\School\PushSchoolFaqsService;
use Database\Seeders\SchoolFaqSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    $this->school = School::factory()->create([
        'name' => 'Al Helal Academy',
        'secret' => 'test-secret',
        'base_url' => 'https://school.test',
    ]);

    $this->actingAs(User::factory()->create());
});

it('seeds the starting FAQ once, for both audiences', function () {
    Queue::fake();
    $this->seed(SchoolFaqSeeder::class);
    $count = SchoolFaq::count();

    SchoolFaq::query()->first()->delete();
    $this->seed(SchoolFaqSeeder::class);

    expect($count)->toBeGreaterThan(10)
        ->and(SchoolFaq::count())->toBe($count - 1)
        ->and(SchoolFaq::where('audience', SchoolFaqAudience::Teacher)->exists())->toBeTrue()
        ->and(SchoolFaq::where('audience', SchoolFaqAudience::Admin)->exists())->toBeTrue();
});

it('sends only the active FAQ to the school with the whole body signed', function () {
    Queue::fake();
    $faq = SchoolFaq::factory()->create(['category' => 'Marks', 'question' => 'How?', 'answer' => 'Like this.', 'sort_order' => 2]);
    SchoolFaq::factory()->forAdmins()->create(['category' => 'Fees', 'question' => 'Fees?', 'answer' => 'Here.', 'sort_order' => 1]);
    SchoolFaq::factory()->inactive()->create();
    Http::fake(['school.test/*' => Http::response(['synced' => 2])]);

    expect(app(PushSchoolFaqsService::class)->handle($this->school))->toBe(2);

    /** @var Request $request */
    [$request] = Http::recorded()->sole();

    expect($request->url())->toBe('https://school.test/api/central/faqs')
        ->and($request->header('X-Signature')[0])->toBe(hash_hmac('sha256', $request->header('X-Timestamp')[0].'.'.$request->body(), 'test-secret'))
        ->and($request['faqs'])->toHaveCount(2)
        ->and($request['faqs'][0]['audience'])->toBe('admin')
        ->and($request['faqs'][1])->toBe([
            'id' => $faq->id,
            'category' => 'Marks',
            'question' => 'How?',
            'answer' => 'Like this.',
            'audience' => 'teacher',
            'sort_order' => 2,
        ]);
});

it('queues a push to every school whenever a FAQ is added, edited or deleted', function () {
    Queue::fake();

    $livewire = Livewire::test(ManageSchoolFaqs::class)
        ->callAction(CreateAction::class, [
            'category' => 'Marks',
            'question' => 'How do I enter marks?',
            'answer' => 'Open the exam.',
            'audience' => 'teacher',
            'sort_order' => 1,
            'is_active' => true,
        ])
        ->assertHasNoActionErrors();

    $faq = SchoolFaq::query()->sole();

    expect($faq->audience)->toBe(SchoolFaqAudience::Teacher);
    Queue::assertPushed(PushSchoolFaqsToAllSchools::class);

    Queue::fake();
    $livewire->callAction(TestAction::make(EditAction::class)->table($faq), ['question' => 'Edited?'])->assertHasNoActionErrors();
    Queue::assertPushed(PushSchoolFaqsToAllSchools::class);

    Queue::fake();
    $livewire->callAction(TestAction::make(DeleteAction::class)->table($faq));
    Queue::assertPushed(PushSchoolFaqsToAllSchools::class);

    expect(SchoolFaq::count())->toBe(0);
});

it('pushes to every active school and skips the ones that fail', function () {
    Queue::fake();
    SchoolFaq::factory()->create();
    School::factory()->create(['name' => 'Down School', 'base_url' => 'https://down.test']);
    School::factory()->inactive()->create(['base_url' => 'https://inactive.test']);

    Http::fake([
        'school.test/*' => Http::response(['synced' => 1]),
        'down.test/*' => Http::response([], 500),
    ]);

    app()->call([new PushSchoolFaqsToAllSchools, 'handle']);

    Http::assertSentCount(2);
    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'inactive.test'));
});

it('syncs the FAQ to every school from the Sync to schools button', function () {
    Queue::fake();
    SchoolFaq::factory()->create();
    School::factory()->create(['name' => 'Down School', 'base_url' => 'https://down.test']);

    Http::fake([
        'school.test/*' => Http::response(['synced' => 1]),
        'down.test/*' => Http::response([], 404),
    ]);

    Livewire::test(ManageSchoolFaqs::class)
        ->assertActionHasLabel('pushToAllSchools', 'Sync to schools')
        ->callAction('pushToAllSchools')
        ->assertNotified('1 টি স্কুলে গেছে, 1 টিতে যায়নি');

    Http::assertSentCount(2);
});

it('resends the FAQ from the school page', function () {
    Http::fake(['school.test/*' => Http::response(['synced' => 0])]);

    Livewire::test(EditSchool::class, ['record' => $this->school->id])
        ->callAction(TestAction::make('pushFaqs'))
        ->assertNotified('Al Helal Academy: 0 টি FAQ সেট হয়েছে');

    Http::assertSentCount(1);
});

it('explains why the school did not take the FAQ', function (Closure $fake, string $expected) {
    $fake();

    $exception = rescue(fn () => app(PushSchoolFaqsService::class)->handle($this->school), fn (Throwable $e) => $e, report: false);

    expect(PushSchoolFaqsService::describeFailure($exception))->toContain($expected);
})->with([
    'school software too old' => [fn () => Http::fake(['school.test/*' => Http::response([], 404)]), '404'],
    'school refuses the list' => [fn () => Http::fake(['school.test/*' => Http::response([], 422)]), '422'],
    'answer is not a count' => [fn () => Http::fake(['school.test/*' => Http::response(['hello' => 'world'])]), 'প্রত্যাশিত মতো নয়'],
]);
