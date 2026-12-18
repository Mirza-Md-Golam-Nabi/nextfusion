<?php

use App\Enums\InvoiceItemType;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\CustomInvoices\CustomInvoiceResource;
use App\Filament\Resources\CustomInvoices\Pages\CreateCustomInvoice;
use App\Filament\Resources\CustomInvoices\Pages\ListCustomInvoices;
use App\Filament\Resources\CustomInvoices\Pages\ViewCustomInvoice;
use App\Filament\Resources\SchoolInvoices\Pages\ListSchoolInvoices;
use App\Filament\Resources\SchoolInvoices\SchoolInvoiceResource;
use App\Models\School;
use App\Models\SchoolInvoice;
use App\Models\Setting;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 18));

    $this->actingAs(User::factory()->create());
});

/**
 * Adds one line to an invoice.
 */
function addCustomLine(SchoolInvoice $invoice, string $description = 'Website design', float $quantity = 1, float $unitPrice = 15000): SchoolInvoice
{
    $invoice->items()->create([
        'type' => InvoiceItemType::Service,
        'description' => $description,
        'quantity' => $quantity,
        'unit_price' => $unitPrice,
    ]);

    return $invoice->refresh();
}

it('creates a draft for any client with no school and no billing month', function () {
    Setting::setMany(['invoice_vat_percent' => '5']);

    $component = Livewire::test(CreateCustomInvoice::class)
        ->assertSchemaStateSet(fn (array $state): bool => (float) $state['vat_percent'] === 5.0)
        ->fillForm([
            'bill_to_name' => 'Rahman Traders',
            'bill_to_contact_person' => 'Mr. Rahman',
            'bill_to_phone' => '01711000000',
            'discount_amount' => 1000,
            'vat_percent' => 0,
        ]);

    $itemKey = array_key_first($component->get('data.items'));

    $component
        ->set("data.items.{$itemKey}.type", InvoiceItemType::Service->value)
        ->set("data.items.{$itemKey}.description", 'Website design')
        ->set("data.items.{$itemKey}.quantity", 2)
        ->set("data.items.{$itemKey}.unit", 'page')
        ->set("data.items.{$itemKey}.unit_price", 5000)
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertRedirect();

    $invoice = SchoolInvoice::sole();

    expect($invoice->isCustom())->toBeTrue()
        ->and($invoice->status)->toBe(InvoiceStatus::Draft)
        ->and($invoice->billing_month)->toBeNull()
        ->and($invoice->bill_to_name)->toBe('Rahman Traders')
        ->and($invoice->total)->toBe('9000.00')
        ->and($invoice->items()->sole()->description)->toBe('Website design');
});

it('needs a client name and at least one line', function () {
    $component = Livewire::test(CreateCustomInvoice::class)
        ->fillForm(['bill_to_name' => null]);

    $component->set('data.items', [])
        ->call('create')
        ->assertHasFormErrors(['bill_to_name' => 'required', 'items']);

    expect(SchoolInvoice::count())->toBe(0);
});

it('does not offer the per-head school fees as a line type', function () {
    expect(InvoiceItemType::otherBillOptions())
        ->not->toHaveKeys(['student_fee', 'teacher_fee', 'staff_fee'])
        ->toHaveKeys(['setup', 'sms', 'hosting', 'service', 'other']);
});

it('keeps custom and school invoices on their own lists', function () {
    $schoolInvoice = SchoolInvoice::factory()->for(School::factory())->withStudentFee()->create();
    $customInvoice = SchoolInvoice::factory()->custom()->create();

    Livewire::test(ListCustomInvoices::class)
        ->assertCanSeeTableRecords([$customInvoice])
        ->assertCanNotSeeTableRecords([$schoolInvoice]);

    Livewire::test(ListSchoolInvoices::class)
        ->assertCanSeeTableRecords([$schoolInvoice])
        ->assertCanNotSeeTableRecords([$customInvoice]);

    $this->get(SchoolInvoiceResource::getUrl('view', ['record' => $customInvoice]))->assertNotFound();
    $this->get(CustomInvoiceResource::getUrl('view', ['record' => $schoolInvoice]))->assertNotFound();
});

it('shares one number series with school invoices', function () {
    Setting::setMany(['invoice_number_prefix' => 'NF']);

    $schoolInvoice = SchoolInvoice::factory()->for(School::factory())->withStudentFee()->issued()->create();
    $customInvoice = addCustomLine(SchoolInvoice::factory()->custom()->create());

    Livewire::test(ViewCustomInvoice::class, ['record' => $customInvoice->id])
        ->callAction('issue')
        ->assertNotified();

    expect($schoolInvoice->invoice_number)->toBe('NF-2026-0001')
        ->and($customInvoice->refresh()->invoice_number)->toBe('NF-2026-0002')
        ->and($customInvoice->status)->toBe(InvoiceStatus::Unpaid);

    $this->get(CustomInvoiceResource::getUrl('edit', ['record' => $customInvoice]))->assertForbidden();
});

it('takes payments and cancels like a school invoice', function () {
    $invoice = addCustomLine(SchoolInvoice::factory()->custom()->create(), unitPrice: 2000);
    $invoice->issue();

    Livewire::test(ViewCustomInvoice::class, ['record' => $invoice->id])
        ->callAction('recordPayment', ['amount' => 2000, 'paid_on' => today()->toDateString(), 'method' => PaymentMethod::Cash->value])
        ->assertHasNoFormErrors();

    expect($invoice->refresh()->status)->toBe(InvoiceStatus::Paid);

    $unpaid = addCustomLine(SchoolInvoice::factory()->custom()->create());
    $unpaid->issue();

    Livewire::test(ViewCustomInvoice::class, ['record' => $unpaid->id])
        ->callAction('cancel', ['reason' => 'Client changed the order'])
        ->assertNotified();

    expect($unpaid->refresh()->status)->toBe(InvoiceStatus::Cancelled);
});

it('prints for the client and links back to the custom invoice', function () {
    $invoice = addCustomLine(SchoolInvoice::factory()->custom()->create(['bill_to_name' => 'Rahman Traders']), unitPrice: 3000);

    $this->get(Filament::getPanel('admin')->route('school-invoices.print', ['invoice' => $invoice]))
        ->assertOk()
        ->assertSee('Rahman Traders')
        ->assertSee('Website design')
        ->assertSee('Three Thousand Taka Only')
        ->assertSee(CustomInvoiceResource::getUrl('view', ['record' => $invoice]), escape: false);
});
