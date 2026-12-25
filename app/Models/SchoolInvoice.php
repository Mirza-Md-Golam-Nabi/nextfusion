<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use Database\Factories\SchoolInvoiceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;

/**
 * An official bill from NextFusion to one school, or — with no school — a
 * custom invoice to any other client. A draft can be edited freely and has no
 * number; issuing gives it the next number in the year's series (one series
 * for both kinds) and freezes it. A wrong issued invoice is cancelled, never
 * deleted, so the number series has no holes.
 */
class SchoolInvoice extends Model
{
    /** @use HasFactory<SchoolInvoiceFactory> */
    use HasFactory;

    public const DEFAULT_NUMBER_PREFIX = 'NF';

    protected $fillable = [
        'school_id',
        'billing_year',
        'billing_month',
        'period_start',
        'period_end',
        'issue_date',
        'due_date',
        'bill_to_name',
        'bill_to_contact_person',
        'bill_to_phone',
        'bill_to_email',
        'bill_to_address',
        'discount_amount',
        'vat_percent',
        'notes',
        'invoice_signature_id',
    ];

    protected $attributes = [
        'status' => 'draft',
        'discount_amount' => 0,
        'vat_percent' => 0,
    ];

    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'billing_year' => 'integer',
            'billing_month' => 'integer',
            'period_start' => 'date',
            'period_end' => 'date',
            'issue_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'vat_percent' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'issued_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Totals and the payment status are always derived from the items and
     * payments in the database, so they can never drift from what is printed.
     */
    protected static function booted(): void
    {
        static::saving(function (SchoolInvoice $invoice): void {
            $invoice->applyTotals();

            if ($invoice->isDirty('invoice_signature_id')) {
                $invoice->copySignature();
            }
        });
    }

    // Relationships
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SchoolInvoiceItem::class)->orderBy('sort')->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SchoolInvoicePayment::class)->orderBy('paid_on')->orderBy('id');
    }

    /**
     * The chosen signature, still found after it is deleted from the list.
     */
    public function signature(): BelongsTo
    {
        return $this->belongsTo(InvoiceSignature::class, 'invoice_signature_id')->withTrashed();
    }

    // Scopes
    public function scopeOutstanding(Builder $query): void
    {
        $query->whereIn('status', InvoiceStatus::outstanding());
    }

    public function scopeOverdue(Builder $query): void
    {
        $query->outstanding()->whereDate('due_date', '<', today());
    }

    /**
     * Invoices billed to a school — the School Invoices menu.
     */
    public function scopeForSchools(Builder $query): void
    {
        $query->whereNotNull('school_id');
    }

    /**
     * Invoices to any other client, with no school — the Custom Invoices menu.
     */
    public function scopeCustom(Builder $query): void
    {
        $query->whereNull('school_id');
    }

    /**
     * Recomputes subtotal, VAT, total, paid amount and — for issued invoices —
     * the payment status. Works in paisa so rounding never loses a taka. The
     * amounts are recomputed only while the invoice is a draft (or is being
     * issued from one): an issued invoice keeps the amounts it was sent with,
     * even if the arithmetic changes later.
     */
    public function applyTotals(): void
    {
        $paidPaisa = $this->exists ? self::toPaisa($this->payments()->sum('amount')) : 0;
        $this->amount_paid = self::fromPaisa($paidPaisa);

        if ($this->wasDraftBeforeThisSave()) {
            $this->applyAmounts();
        }

        $totalPaisa = self::toPaisa($this->total);

        if (in_array($this->status, [InvoiceStatus::Draft, InvoiceStatus::Cancelled], true)) {
            return;
        }

        $this->status = match (true) {
            $paidPaisa >= $totalPaisa => InvoiceStatus::Paid,
            $paidPaisa > 0 => InvoiceStatus::PartiallyPaid,
            default => InvoiceStatus::Unpaid,
        };
    }

    /**
     * New, or stored as a draft — the invoice's amounts are not frozen yet.
     */
    private function wasDraftBeforeThisSave(): bool
    {
        $storedStatus = $this->getOriginal('status');

        return ! $this->exists || $storedStatus === null || $storedStatus === InvoiceStatus::Draft;
    }

    private function applyAmounts(): void
    {
        $totals = self::calculateTotals(
            $this->exists ? self::toPaisa($this->items()->sum('amount')) : 0,
            $this->discount_amount,
            $this->vat_percent,
        );

        $this->subtotal = self::fromPaisa($totals['subtotal']);
        // A new invoice is saved before its items, so its subtotal is still 0:
        // capping the discount now would wipe it. It is capped once the items
        // are saved and the invoice is recalculated.
        if ($this->exists) {
            $this->discount_amount = self::fromPaisa($totals['discount']);
        }
        $this->vat_amount = self::fromPaisa($totals['vat']);
        $this->total = self::fromPaisa($totals['total']);
    }

    /**
     * Re-saves an invoice from a fresh copy after its items or payments change.
     * A fresh copy matters: a stale in-memory invoice may already hold the
     * "new" values, so saving it would see nothing dirty and write nothing.
     */
    public static function recalculate(int $invoiceId): void
    {
        self::query()->find($invoiceId)?->save();
    }

    /**
     * The one place the invoice arithmetic lives — used for saving and for the
     * live preview in the form. VAT is on the subtotal; the discount comes off
     * the subtotal plus VAT and is capped at it. All values in paisa.
     *
     * @return array{subtotal: int, vat: int, subtotal_with_vat: int, discount: int, total: int}
     */
    public static function calculateTotals(int $subtotalPaisa, string|int|float|null $discount, string|int|float|null $vatPercent): array
    {
        $vatPaisa = (int) round($subtotalPaisa * max(0, (float) ($vatPercent ?? 0)) / 100);
        $subtotalWithVatPaisa = $subtotalPaisa + $vatPaisa;
        $discountPaisa = max(0, min(self::toPaisa($discount ?? 0), $subtotalWithVatPaisa));

        return [
            'subtotal' => $subtotalPaisa,
            'vat' => $vatPaisa,
            'subtotal_with_vat' => $subtotalWithVatPaisa,
            'discount' => $discountPaisa,
            'total' => $subtotalWithVatPaisa - $discountPaisa,
        ];
    }

    public static function lineAmountPaisa(string|int|float|null $quantity, string|int|float|null $unitPrice): int
    {
        return (int) round(((float) ($quantity ?? 0)) * self::toPaisa($unitPrice ?? 0));
    }

    /**
     * Gives the draft its number and sends it out. From here on the amounts
     * are frozen.
     */
    public function issue(): void
    {
        if ($this->status !== InvoiceStatus::Draft) {
            throw new LogicException('Only a draft invoice can be issued.');
        }

        if (! $this->items()->exists()) {
            throw new LogicException('An invoice needs at least one item before it is issued.');
        }

        DB::transaction(function (): void {
            $this->invoice_number = self::nextNumber($this->issue_date);
            $this->status = InvoiceStatus::Unpaid;
            $this->issued_at = now();
            $this->save();
        });
    }

    /**
     * Voids an invoice. Its number stays taken and it stays on record.
     */
    public function cancel(string $reason): void
    {
        if ($this->status === InvoiceStatus::Cancelled) {
            throw new LogicException('This invoice is already cancelled.');
        }

        if ($this->payments()->exists()) {
            throw new LogicException('Remove the payments on this invoice before cancelling it.');
        }

        $this->status = InvoiceStatus::Cancelled;
        $this->cancelled_at = now();
        $this->cancellation_reason = $reason;
        $this->save();
    }

    /**
     * The next number in the issue year's series, e.g. NF-2026-0007. Locks the
     * year's rows so two admins issuing at once cannot get the same number.
     */
    public static function nextNumber(Carbon $issueDate): string
    {
        $prefix = Setting::get('invoice_number_prefix') ?: self::DEFAULT_NUMBER_PREFIX;
        $seriesPrefix = "{$prefix}-{$issueDate->year}-";

        $lastNumber = self::query()
            ->where('invoice_number', 'like', $seriesPrefix.'%')
            ->lockForUpdate()
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $nextSequence = $lastNumber === null ? 1 : ((int) substr($lastNumber, strlen($seriesPrefix))) + 1;

        return $seriesPrefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Copies the chosen signature onto the invoice, so what is printed stays
     * the same when the signature is later changed or deleted.
     */
    public function copySignature(): void
    {
        $signature = $this->signature()->first();

        $this->signatory_name = $signature?->name;
        $this->signatory_designation = $signature?->designation;
        $this->signature_image = $signature?->image;
    }

    /**
     * The signature image embedded for printing — the file itself is private.
     * Null when there is none, which leaves a blank line to sign by hand.
     */
    public function signatureImageDataUri(): ?string
    {
        $disk = Storage::disk(InvoiceSignature::IMAGE_DISK);

        if ($this->signature_image === null || ! $disk->exists($this->signature_image)) {
            return null;
        }

        return 'data:'.$disk->mimeType($this->signature_image).';base64,'.base64_encode($disk->get($this->signature_image));
    }

    public function isCustom(): bool
    {
        return $this->school_id === null;
    }

    public function isDraft(): bool
    {
        return $this->status === InvoiceStatus::Draft;
    }

    public function isCancelled(): bool
    {
        return $this->status === InvoiceStatus::Cancelled;
    }

    /**
     * Issued, not cancelled, and not yet paid in full — payments can be taken.
     */
    public function acceptsPayments(): bool
    {
        return $this->status->isOutstanding();
    }

    public function isOverdue(): bool
    {
        return $this->status->isOutstanding() && $this->due_date->lt(today());
    }

    public function balanceDue(): string
    {
        return self::fromPaisa(max(0, self::toPaisa($this->total) - self::toPaisa($this->amount_paid)));
    }

    /**
     * What appears where the number goes — drafts have none yet.
     */
    public function getDisplayNumberAttribute(): string
    {
        return $this->invoice_number ?? 'DRAFT-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * The billed period: the dates on a custom invoice, e.g. "01 Dec 2026 -
     * 31 Dec 2026", or the billed month on a school invoice, e.g. "November
     * 2026". Null when the invoice names no period.
     */
    public function getPeriodLabelAttribute(): ?string
    {
        if ($this->period_start !== null && $this->period_end !== null) {
            return $this->period_start->format('d M Y').' - '.$this->period_end->format('d M Y');
        }

        if ($this->billing_year === null || $this->billing_month === null) {
            return null;
        }

        return Carbon::create($this->billing_year, $this->billing_month)->format('F Y');
    }

    /**
     * What the VAT row is called, e.g. "VAT (5%)".
     */
    public function getVatLabelAttribute(): string
    {
        return 'VAT ('.rtrim(rtrim(number_format((float) $this->vat_percent, 2, '.', ''), '0'), '.').'%)';
    }

    /**
     * Subtotal plus VAT — the amount the discount comes off.
     */
    public function subtotalWithVat(): string
    {
        return self::fromPaisa(self::toPaisa($this->subtotal) + self::toPaisa($this->vat_amount));
    }

    public static function money(string|int|float|null $amount): string
    {
        return '৳ '.number_format((float) ($amount ?? 0), 2);
    }

    public static function toPaisa(string|int|float|null $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public static function fromPaisa(int $paisa): string
    {
        return number_format($paisa / 100, 2, '.', '');
    }
}
