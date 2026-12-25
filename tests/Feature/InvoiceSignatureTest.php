<?php

use App\Enums\InvoiceItemType;
use App\Enums\SchoolReportSource;
use App\Filament\Resources\CustomInvoices\Pages\CreateCustomInvoice;
use App\Filament\Resources\CustomInvoices\Pages\EditCustomInvoice;
use App\Filament\Resources\InvoiceSignatures\Pages\ManageInvoiceSignatures;
use App\Filament\Resources\SchoolInvoices\Actions\PrintInvoiceAction;
use App\Filament\Resources\SchoolInvoices\Pages\CreateSchoolInvoice;
use App\Filament\Resources\SchoolInvoices\Pages\ListSchoolInvoices;
use App\Filament\Resources\SchoolInvoices\Pages\ViewSchoolInvoice;
use App\Models\InvoiceSignature;
use App\Models\School;
use App\Models\SchoolInvoice;
use App\Models\Setting;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake(InvoiceSignature::IMAGE_DISK);

    $this->travelTo(now()->setDate(2026, 12, 25));
    $this->actingAs(User::factory()->create());
});

/**
 * A signature whose image file exists on the private disk.
 */
function signatureWithImage(array $attributes = [], string $contents = 'signature-image'): InvoiceSignature
{
    $path = InvoiceSignature::IMAGE_DIRECTORY.'/'.fake()->uuid().'.png';
    Storage::disk(InvoiceSignature::IMAGE_DISK)->put($path, $contents);

    return InvoiceSignature::factory()->create(['image' => $path, ...$attributes]);
}

function printedInvoice(SchoolInvoice $invoice)
{
    return test()->get(PrintInvoiceAction::url($invoice))->assertOk();
}

it('adds a signature with its image on the private disk', function () {
    Livewire::test(ManageInvoiceSignatures::class)
        ->callAction(CreateAction::class, [
            'name' => 'Karim Uddin',
            'designation' => 'Managing Director',
            'image' => [UploadedFile::fake()->image('sign.png', 300, 100)],
            'is_default' => true,
            'is_active' => true,
        ])
        ->assertHasNoFormErrors();

    $signature = InvoiceSignature::sole();

    expect($signature->name)->toBe('Karim Uddin')
        ->and($signature->is_default)->toBeTrue();

    Storage::disk(InvoiceSignature::IMAGE_DISK)->assertExists($signature->image);

    Livewire::test(ManageInvoiceSignatures::class)->assertOk()->assertCanSeeTableRecords([$signature]);
});

it('rejects a signature file that is not a png, jpg or webp image', function () {
    Livewire::test(ManageInvoiceSignatures::class)
        ->callAction(CreateAction::class, [
            'name' => 'Karim Uddin',
            'image' => [UploadedFile::fake()->create('sign.pdf', 10, 'application/pdf')],
        ])
        ->assertHasFormErrors(['image']);

    expect(InvoiceSignature::count())->toBe(0);
});

it('keeps only one default, and never an inactive one', function () {
    $first = InvoiceSignature::factory()->default()->create();
    $second = InvoiceSignature::factory()->create();

    Livewire::test(ManageInvoiceSignatures::class)
        ->callAction(TestAction::make(EditAction::class)->table($second), ['is_default' => true])
        ->assertHasNoFormErrors();

    expect($first->refresh()->is_default)->toBeFalse()
        ->and(InvoiceSignature::defaultId())->toBe($second->id);

    $second->refresh()->update(['is_active' => false]);

    expect($second->is_default)->toBeFalse()
        ->and(InvoiceSignature::defaultId())->toBeNull();
});

it('switches the default from the table, turning the previous one off', function () {
    $first = InvoiceSignature::factory()->default()->create();
    $second = InvoiceSignature::factory()->create();

    $table = Livewire::test(ManageInvoiceSignatures::class)
        ->call('updateTableColumnState', 'is_default', (string) $second->id, true)
        ->assertTableColumnStateSet('is_default', false, $first)
        ->assertTableColumnStateSet('is_default', true, $second);

    expect(InvoiceSignature::defaultId())->toBe($second->id);

    $table->call('updateTableColumnState', 'is_default', (string) $second->id, false);

    expect(InvoiceSignature::defaultId())->toBeNull();
});

it('turns a signature off from the table, and will not make it default while it is off', function () {
    $signature = InvoiceSignature::factory()->default()->create();

    Livewire::test(ManageInvoiceSignatures::class)
        ->call('updateTableColumnState', 'is_active', (string) $signature->id, false)
        ->assertTableColumnStateSet('is_default', false, $signature)
        ->call('updateTableColumnState', 'is_default', (string) $signature->id, true);

    expect($signature->refresh()->is_active)->toBeFalse()
        ->and($signature->is_default)->toBeFalse();
});

it('starts a new invoice on the default signature and saves the one chosen instead', function () {
    $default = InvoiceSignature::factory()->default()->create();
    $chosen = signatureWithImage(['name' => 'Rahima Begum', 'designation' => 'Accounts Manager']);

    Livewire::test(CreateSchoolInvoice::class)
        ->assertSchemaStateSet(['invoice_signature_id' => $default->id]);

    $component = Livewire::test(CreateCustomInvoice::class)
        ->assertSchemaStateSet(['invoice_signature_id' => $default->id])
        ->fillForm(['bill_to_name' => 'Rahman Traders', 'invoice_signature_id' => $chosen->id]);

    $itemKey = array_key_first($component->get('data.items'));

    $component
        ->set("data.items.{$itemKey}.type", InvoiceItemType::Service->value)
        ->set("data.items.{$itemKey}.description", 'Website design')
        ->set("data.items.{$itemKey}.quantity", 1)
        ->set("data.items.{$itemKey}.unit_price", 5000)
        ->call('create')
        ->assertHasNoFormErrors();

    printedInvoice(SchoolInvoice::sole())
        ->assertSeeInOrder(['data:image/png;base64,'.base64_encode('signature-image'), 'Rahima Begum', 'Accounts Manager'], escape: false);
});

it('does not offer an inactive or deleted signature, except on an invoice already using it', function () {
    $active = InvoiceSignature::factory()->create();
    $inactive = InvoiceSignature::factory()->inactive()->create();
    $deleted = InvoiceSignature::factory()->create();
    $deleted->delete();

    expect(array_keys(InvoiceSignature::options()))->toBe([$active->id])
        ->and(InvoiceSignature::options($deleted->id))->toHaveKeys([$active->id, $deleted->id])
        ->and(InvoiceSignature::options($deleted->id))->not->toHaveKey($inactive->id);

    Livewire::test(CreateCustomInvoice::class)
        ->fillForm(['bill_to_name' => 'Rahman Traders', 'invoice_signature_id' => $inactive->id])
        ->call('create')
        ->assertHasFormErrors(['invoice_signature_id']);
});

it('puts the signature chosen in Generate monthly invoices on every draft', function () {
    $signature = InvoiceSignature::factory()->create(['name' => 'Rahima Begum']);

    School::factory()->count(2)->create(['rate_per_student' => 10])->each(fn (School $school) => $school->reports()->create([
        'total_students' => 100,
        'report_year' => 2026,
        'report_month' => 11,
        'reported_at' => now(),
        'source' => SchoolReportSource::Push,
    ]));

    Livewire::test(ListSchoolInvoices::class)
        ->callAction('generateMonthly', ['month' => 11, 'year' => 2026, 'invoice_signature_id' => $signature->id])
        ->assertHasNoFormErrors();

    expect(SchoolInvoice::pluck('signatory_name')->all())->toBe(['Rahima Begum', 'Rahima Begum']);
});

it('keeps an invoice as it was made when its signature is changed and deleted', function () {
    $signature = signatureWithImage(['name' => 'Rahima Begum', 'designation' => 'Accounts Manager']);
    $invoice = SchoolInvoice::factory()->withStudentFee()->issued()->create(['invoice_signature_id' => $signature->id]);

    $signature->update(['name' => 'Someone Else', 'image' => null]);

    Livewire::test(ManageInvoiceSignatures::class)
        ->callAction(TestAction::make(DeleteAction::class)->table($signature));

    expect(InvoiceSignature::count())->toBe(0);

    printedInvoice($invoice->refresh())
        ->assertSee('Rahima Begum')
        ->assertSee(base64_encode('signature-image'), escape: false)
        ->assertDontSee('Someone Else');

    Livewire::test(ViewSchoolInvoice::class, ['record' => $invoice->id])->assertSee('Rahima Begum');
});

it('brings a draft up to date with its signature when the draft is saved', function () {
    $signature = InvoiceSignature::factory()->create();
    $invoice = SchoolInvoice::factory()->custom()->create(['invoice_signature_id' => $signature->id]);
    $invoice->items()->create(['type' => InvoiceItemType::Service, 'description' => 'Website design', 'quantity' => 1, 'unit_price' => 100]);

    $signature->update(['image' => signatureWithImage()->image]);

    Livewire::test(EditCustomInvoice::class, ['record' => $invoice->id])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($invoice->refresh()->signature_image)->toBe($signature->image);

    Livewire::test(EditCustomInvoice::class, ['record' => $invoice->id])
        ->fillForm(['invoice_signature_id' => null])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($invoice->refresh()->signature_image)->toBeNull()
        ->and($invoice->signatory_name)->toBeNull();
});

it('prints a blank line to sign by hand when there is no signature or its file is missing', function () {
    printedInvoice(SchoolInvoice::factory()->withStudentFee()->create())
        ->assertSee('Authorized Signatory')
        ->assertDontSee('<img src="data:', escape: false);

    $signature = InvoiceSignature::factory()->create(['name' => 'Rahima Begum', 'image' => 'invoice-signatures/missing.png']);

    printedInvoice(SchoolInvoice::factory()->withStudentFee()->create(['invoice_signature_id' => $signature->id]))
        ->assertSee('Rahima Begum')
        ->assertDontSee('<img src="data:', escape: false);
});

it('moves the signatory from Site settings to the list and onto the invoices already made', function () {
    $invoice = SchoolInvoice::factory()->create();
    $migration = require database_path('migrations/2026_12_25_060002_add_signature_to_school_invoices_table.php');

    $migration->down();
    Setting::setMany(['invoice_signatory_name' => 'Karim Uddin', 'invoice_signatory_title' => 'Managing Director']);
    $migration->up();

    expect(InvoiceSignature::sole())
        ->name->toBe('Karim Uddin')
        ->is_default->toBeTrue()
        ->and($invoice->refresh()->signatory_name)->toBe('Karim Uddin')
        ->and($invoice->signatory_designation)->toBe('Managing Director')
        ->and(DB::table('settings')->where('key', 'like', 'invoice_signatory%')->count())->toBe(0);
});
