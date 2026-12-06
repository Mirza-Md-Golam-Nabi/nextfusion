<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Database\Factories\SchoolInvoicePaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Money a school paid against one invoice. Several partial payments may add
 * up to the total; the invoice's status follows them.
 */
class SchoolInvoicePayment extends Model
{
    /** @use HasFactory<SchoolInvoicePaymentFactory> */
    use HasFactory;

    protected $fillable = [
        'paid_on',
        'amount',
        'method',
        'reference',
        'note',
        'received_by',
    ];

    protected function casts(): array
    {
        return [
            'paid_on' => 'date',
            'amount' => 'decimal:2',
            'method' => PaymentMethod::class,
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn (SchoolInvoicePayment $payment) => SchoolInvoice::recalculate($payment->school_invoice_id));
        static::deleted(fn (SchoolInvoicePayment $payment) => SchoolInvoice::recalculate($payment->school_invoice_id));
    }

    // Relationships
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SchoolInvoice::class, 'school_invoice_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
