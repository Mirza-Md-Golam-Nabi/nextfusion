<?php

namespace App\Models;

use App\Enums\InvoiceItemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line on a school invoice — the monthly student fee or any other bill.
 */
class SchoolInvoiceItem extends Model
{
    protected $fillable = [
        'type',
        'description',
        'quantity',
        'unit',
        'unit_price',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'type' => InvoiceItemType::class,
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'amount' => 'decimal:2',
            'sort' => 'integer',
        ];
    }

    /**
     * The line amount is always quantity × unit price, and the invoice's totals
     * follow every change to its lines.
     */
    protected static function booted(): void
    {
        static::saving(function (SchoolInvoiceItem $item): void {
            $item->amount = SchoolInvoice::fromPaisa(SchoolInvoice::lineAmountPaisa($item->quantity, $item->unit_price));
        });

        static::saved(fn (SchoolInvoiceItem $item) => SchoolInvoice::recalculate($item->school_invoice_id));
        static::deleted(fn (SchoolInvoiceItem $item) => SchoolInvoice::recalculate($item->school_invoice_id));
    }

    // Relationships
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SchoolInvoice::class, 'school_invoice_id');
    }

    /**
     * The quantity without trailing zeros: "250", "1.5".
     */
    public function getQuantityLabelAttribute(): string
    {
        return rtrim(rtrim(number_format((float) $this->quantity, 2, '.', ','), '0'), '.');
    }
}
