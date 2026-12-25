<?php

use App\Enums\InvoiceItemType;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\SchoolReportSource;
use App\Filament\Resources\SchoolInvoices\Actions\PrintInvoiceAction;
use App\Filament\Resources\SchoolInvoices\Pages\CreateSchoolInvoice;
use App\Filament\Resources\SchoolInvoices\Pages\ListSchoolInvoices;
use App\Filament\Resources\SchoolInvoices\Pages\ViewSchoolInvoice;
use App\Filament\Resources\SchoolInvoices\SchoolInvoiceResource;
use App\Models\School;
use App\Models\SchoolInvoice;
use App\Models\Setting;
use App\Models\User;
use App\Services\Invoice\CreateMonthlyInvoiceService;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 22));

    $this->school = School::factory()->create([
        'name' => 'Al Helal Academy',
        'rate_per_student' => 12.5,
        'billing_contact_person' => 'Head Teacher',
        'billing_address' => 'Mirpur, Dhaka',
    ]);

    $this->school->reports()->create([
        'total_students' => 240,
        'report_year' => 2026,
        'report_month' => 10,
        'reported_at' => now()->setDate(2026, 10, 31),
        'source' => SchoolReportSource::Push,
    ]);
});

/**
 * The form may hold an item's type as the enum or as its raw value.
 */
function invoiceItemTypeValue(InvoiceItemType|string|null $type): ?string
{
    return $type instanceof InvoiceItemType ? $type->value : $type;
}

it('drafts a month invoice from the reported student count and the school rate', function () {
    $invoice = app(CreateMonthlyInvoiceService::class)->handle($this->school, 2026, 10);

    expect($invoice->status)->toBe(InvoiceStatus::Draft)
        ->and($invoice->invoice_number)->toBeNull()
        ->and($invoice->bill_to_name)->toBe('Al Helal Academy')
        ->and($invoice->bill_to_address)->toBe('Mirpur, Dhaka')
        ->and($invoice->total)->toBe('3000.00');

    $item = $invoice->items->sole();

    expect($item->type)->toBe(InvoiceItemType::StudentFee)
        ->and($item->quantity_label)->toBe('240')
        ->and($item->amount)->toBe('3000.00')
        ->and($item->description)->toContain('October 2026');
});

it('bills teachers and staff at the per-student rate on their own lines', function () {
    $this->school->reportFor(2026, 10)->update(['total_teachers' => 20, 'total_staff' => 6]);

    $invoice = app(CreateMonthlyInvoiceService::class)->handle($this->school, 2026, 10);

    $items = $invoice->items()->orderBy('sort')->get();

    expect($items->pluck('type')->all())->toBe([InvoiceItemType::StudentFee, InvoiceItemType::TeacherFee, InvoiceItemType::StaffFee])
        ->and($items->pluck('quantity_label')->all())->toBe(['240', '20', '6'])
        ->and($items->pluck('unit')->all())->toBe(['student', 'teacher', 'staff'])
        ->and($items->pluck('amount')->all())->toBe(['3000.00', '250.00', '75.00'])
        ->and($items[1]->description)->toContain('teachers')->toContain('October 2026')
        ->and($invoice->total)->toBe('3325.00');
});

it('leaves out a teacher or staff line when the count is zero or was never sent', function (?int $teachers, ?int $staff, array $expectedTypes) {
    $this->school->reportFor(2026, 10)->update(['total_teachers' => $teachers, 'total_staff' => $staff]);

    $invoice = app(CreateMonthlyInvoiceService::class)->handle($this->school, 2026, 10);

    expect($invoice->items()->orderBy('sort')->pluck('type')->all())->toBe($expectedTypes);
})->with([
    'older school version, nothing sent' => [null, null, [InvoiceItemType::StudentFee]],
    'no staff' => [12, 0, [InvoiceItemType::StudentFee, InvoiceItemType::TeacherFee]],
    'teacher count unknown' => [null, 4, [InvoiceItemType::StudentFee, InvoiceItemType::StaffFee]],
]);

it('refuses to bill a month twice, a month with no report, or a school with no rate', function () {
    $service = app(CreateMonthlyInvoiceService::class);
    $service->handle($this->school, 2026, 10);

    expect(fn () => $service->handle($this->school, 2026, 10))->toThrow(RuntimeException::class, 'আগেই তৈরি হয়েছে')
        ->and(fn () => $service->handle($this->school, 2026, 9))->toThrow(RuntimeException::class, 'পাঠায়নি');

    $this->school->update(['rate_per_student' => null]);

    expect(fn () => $service->handle($this->school, 2026, 9))->toThrow(RuntimeException::class, 'চার্জ ঠিক করা নেই');
});

it('frees the month again once its invoice is cancelled', function () {
    $service = app(CreateMonthlyInvoiceService::class);
    $first = $service->handle($this->school, 2026, 10);
    $first->issue();
    $first->cancel('Wrong student count');

    expect($service->handle($this->school, 2026, 10)->exists)->toBeTrue();
});

it('adds other bills, adds VAT on the subtotal, then takes the discount off the subtotal plus VAT', function () {
    $invoice = SchoolInvoice::factory()->for($this->school)->withStudentFee(200, 10)->create();
    $invoice->items()->create(['type' => InvoiceItemType::Setup, 'description' => 'Setup fee', 'quantity' => 1, 'unit_price' => 5000]);

    $invoice->update(['discount_amount' => 1000, 'vat_percent' => 15]);

    expect($invoice->refresh())
        ->subtotal->toBe('7000.00')
        ->vat_amount->toBe('1050.00')
        ->discount_amount->toBe('1000.00')
        ->total->toBe('7050.00')
        ->and($invoice->subtotalWithVat())->toBe('8050.00');

    $invoice->update(['discount_amount' => 99999]);

    expect($invoice->refresh())->discount_amount->toBe('8050.00')->total->toBe('0.00');
});

it('keeps the amounts an issued invoice was sent with when it is saved again', function () {
    $invoice = SchoolInvoice::factory()->for($this->school)->withStudentFee(200, 10)->create(['vat_percent' => 5])->refresh();
    $invoice->issue();

    SchoolInvoice::query()->whereKey($invoice->id)->update(['vat_amount' => 50, 'total' => 2050]);
    $invoice->refresh()->payments()->create(['amount' => 2050, 'paid_on' => today(), 'method' => PaymentMethod::Cash]);

    expect($invoice->refresh())
        ->vat_amount->toBe('50.00')
        ->total->toBe('2050.00')
        ->status->toBe(InvoiceStatus::Paid);
});

it('numbers invoices in sequence only when they are issued', function () {
    Setting::setMany(['invoice_number_prefix' => 'NF']);

    $first = SchoolInvoice::factory()->for($this->school)->withStudentFee()->create();
    $second = SchoolInvoice::factory()->for($this->school)->withStudentFee()->create();

    $second->issue();
    $first->issue();

    expect($second->invoice_number)->toBe('NF-2026-0001')
        ->and($first->invoice_number)->toBe('NF-2026-0002')
        ->and($first->status)->toBe(InvoiceStatus::Unpaid)
        ->and(fn () => $first->issue())->toThrow(LogicException::class);
});

it('will not issue an invoice with no items', function () {
    $invoice = SchoolInvoice::factory()->for($this->school)->create();

    expect(fn () => $invoice->issue())->toThrow(LogicException::class, 'at least one item');
});

it('follows partial and full payments, and goes back when a payment is removed', function () {
    $invoice = SchoolInvoice::factory()->for($this->school)->withStudentFee(100, 10)->issued()->create();

    $payment = $invoice->payments()->create(['paid_on' => today(), 'amount' => 400, 'method' => PaymentMethod::Bkash]);

    expect($invoice->refresh())->status->toBe(InvoiceStatus::PartiallyPaid)
        ->and($invoice->balanceDue())->toBe('600.00');

    $invoice->payments()->create(['paid_on' => today(), 'amount' => 600, 'method' => PaymentMethod::Cash]);

    expect($invoice->refresh())->status->toBe(InvoiceStatus::Paid)
        ->and($invoice->balanceDue())->toBe('0.00');

    $payment->delete();

    expect($invoice->refresh())->status->toBe(InvoiceStatus::PartiallyPaid)
        ->and($invoice->amount_paid)->toBe('600.00');
});

describe('admin panel', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->create());
    });

    it('fills the student fee line when a school and month are chosen, then saves a draft', function () {
        $this->school->reportFor(2026, 10)->update(['total_teachers' => 0, 'total_staff' => 0]);

        Livewire::test(CreateSchoolInvoice::class)
            ->fillForm([
                'billing_month' => 10,
                'billing_year' => 2026,
                'school_id' => $this->school->id,
            ])
            ->assertSchemaStateSet(fn (array $state): bool => $state['bill_to_name'] === 'Al Helal Academy'
                && collect($state['items'])->contains(fn (array $item): bool => (int) $item['quantity'] === 240 && (float) $item['unit_price'] === 12.5))
            ->call('create')
            ->assertHasNoFormErrors();

        $invoice = SchoolInvoice::sole();

        expect($invoice->status)->toBe(InvoiceStatus::Draft)
            ->and($invoice->total)->toBe('3000.00')
            ->and($invoice->items()->sole()->type)->toBe(InvoiceItemType::StudentFee);
    });

    it('fills the student, teacher and staff lines at the per-student rate, and lets the admin change them before saving', function () {
        $this->school->reportFor(2026, 10)->update(['total_teachers' => 20, 'total_staff' => 6]);

        $component = Livewire::test(CreateSchoolInvoice::class)
            ->fillForm([
                'billing_month' => 10,
                'billing_year' => 2026,
                'school_id' => $this->school->id,
            ]);

        $items = collect($component->get('data.items'));

        expect($items->map(fn (array $item): array => [invoiceItemTypeValue($item['type']), (int) $item['quantity'], (float) $item['unit_price']])->values()->all())
            ->toBe([['student_fee', 240, 12.5], ['teacher_fee', 20, 12.5], ['staff_fee', 6, 12.5]]);

        $staffKey = $items->search(fn (array $item): bool => invoiceItemTypeValue($item['type']) === 'staff_fee');

        $component
            ->set("data.items.{$staffKey}.quantity", 4)
            ->call('create')
            ->assertHasNoFormErrors();

        $invoice = SchoolInvoice::sole();

        expect($invoice->items()->where('type', InvoiceItemType::StaffFee)->sole()->quantity_label)->toBe('4')
            ->and($invoice->total)->toBe('3300.00');
    });

    it('leaves the teacher and staff quantities blank with a warning when the school sent no such counts', function () {
        Livewire::test(CreateSchoolInvoice::class)
            ->fillForm([
                'billing_month' => 10,
                'billing_year' => 2026,
                'school_id' => $this->school->id,
            ])
            ->assertNotified('Al Helal Academy October 2026-এর teacher/staff সংখ্যা পাঠায়নি')
            ->assertSchemaStateSet(fn (array $state): bool => collect($state['items'])
                ->filter(fn (array $item): bool => in_array(invoiceItemTypeValue($item['type']), ['teacher_fee', 'staff_fee'], true))
                ->pluck('quantity')
                ->all() === [null, null])
            ->call('create')
            ->assertHasFormErrors();

        expect(SchoolInvoice::count())->toBe(0);
    });

    it('generates drafts for every billable school and reports the ones it skipped', function () {
        School::factory()->create(['name' => 'No Report School', 'rate_per_student' => 10]);
        School::factory()->inactive()->create(['rate_per_student' => 10]);

        Livewire::test(ListSchoolInvoices::class)
            ->callAction('generateMonthly', ['month' => 10, 'year' => 2026])
            ->assertNotified();

        expect(SchoolInvoice::count())->toBe(1)
            ->and(SchoolInvoice::sole()->school_id)->toBe($this->school->id);
    });

    it('starts Generate monthly invoices on last month', function () {
        $this->travelTo(now()->setDate(2027, 1, 31));

        Livewire::test(ListSchoolInvoices::class)
            ->mountAction('generateMonthly')
            ->assertSchemaStateSet(['month' => 12, 'year' => 2026]);
    });

    it('issues a draft, then locks it against editing and deleting', function () {
        $invoice = SchoolInvoice::factory()->for($this->school)->withStudentFee()->create();

        $this->get(SchoolInvoiceResource::getUrl('edit', ['record' => $invoice]))->assertOk();

        Livewire::test(ViewSchoolInvoice::class, ['record' => $invoice->id])
            ->callAction('issue')
            ->assertNotified();

        expect($invoice->refresh()->invoice_number)->not->toBeNull();

        $this->get(SchoolInvoiceResource::getUrl('edit', ['record' => $invoice]))->assertForbidden();

        Livewire::test(ViewSchoolInvoice::class, ['record' => $invoice->id])
            ->assertActionHidden('edit')
            ->assertActionHidden('delete')
            ->assertActionHidden('issue');
    });

    it('records a payment and rejects more than the balance due', function () {
        $invoice = SchoolInvoice::factory()->for($this->school)->withStudentFee(100, 10)->issued()->create();

        Livewire::test(ViewSchoolInvoice::class, ['record' => $invoice->id])
            ->callAction('recordPayment', ['amount' => 1500, 'paid_on' => today()->toDateString(), 'method' => PaymentMethod::Nagad->value])
            ->assertHasFormErrors(['amount' => 'max']);

        Livewire::test(ViewSchoolInvoice::class, ['record' => $invoice->id])
            ->callAction('recordPayment', ['amount' => 1000, 'paid_on' => today()->toDateString(), 'method' => PaymentMethod::Nagad->value, 'reference' => 'TRX123'])
            ->assertHasNoFormErrors()
            ->assertNotified();

        $payment = $invoice->payments()->sole();

        expect($invoice->refresh()->status)->toBe(InvoiceStatus::Paid)
            ->and($payment->reference)->toBe('TRX123')
            ->and($payment->received_by)->toBe(auth()->id());
    });

    it('cancels an issued invoice with a reason and keeps it on record', function () {
        $invoice = SchoolInvoice::factory()->for($this->school)->withStudentFee()->issued()->create();

        Livewire::test(ViewSchoolInvoice::class, ['record' => $invoice->id])
            ->callAction('cancel', ['reason' => 'Duplicate bill'])
            ->assertNotified();

        expect($invoice->refresh())
            ->status->toBe(InvoiceStatus::Cancelled)
            ->cancellation_reason->toBe('Duplicate bill')
            ->invoice_number->not->toBeNull();
    });

    it('prints the invoice with its number, items, totals and amount in words', function () {
        Setting::setMany(['invoice_company_name' => 'NextFusion Ltd.', 'invoice_payment_instructions' => 'bKash Merchant: 01700000000']);

        $invoice = SchoolInvoice::factory()->for($this->school)->withStudentFee(240, 12.5)->issued()->create(['bill_to_name' => 'Al Helal Academy']);

        $this->get(PrintInvoiceAction::url($invoice))
            ->assertOk()
            ->assertSee($invoice->invoice_number)
            ->assertSee('NextFusion Ltd.')
            ->assertSee('Al Helal Academy')
            ->assertSee('3,000.00')
            ->assertSee('Three Thousand Taka Only')
            ->assertSee('bKash Merchant: 01700000000');
    });

    it('marks a draft invoice as such on the printout', function () {
        $invoice = SchoolInvoice::factory()->for($this->school)->withStudentFee()->create();

        $this->get(PrintInvoiceAction::url($invoice))
            ->assertOk()
            ->assertSee('DRAFT-'.str_pad((string) $invoice->id, 4, '0', STR_PAD_LEFT));
    });
});

it('keeps the printout away from guests', function () {
    $invoice = SchoolInvoice::factory()->for($this->school)->withStudentFee()->create();

    $this->get(PrintInvoiceAction::url($invoice))->assertRedirect();
});
