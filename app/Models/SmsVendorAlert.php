<?php

namespace App\Models;

use Database\Factories\SmsVendorAlertFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A school's report that an SMS provider account refused its SMS for an
 * account-level reason, so every SMS through that account is failing until
 * the account or its settings are fixed here or at the provider.
 */
class SmsVendorAlert extends Model
{
    /** @use HasFactory<SmsVendorAlertFactory> */
    use HasFactory;

    protected $fillable = [
        'school_id',
        'sms_vendor_id',
        'vendor_name',
        'response_code',
        'message',
        'report_count',
        'first_reported_at',
        'last_reported_at',
        'resolved_at',
        'resolved_by',
    ];

    protected $attributes = [
        'report_count' => 1,
    ];

    protected function casts(): array
    {
        return [
            'report_count' => 'integer',
            'first_reported_at' => 'datetime',
            'last_reported_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<SmsVendorAlert>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }

    public function isOpen(): bool
    {
        return $this->resolved_at === null;
    }

    // Relationships
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function smsVendor(): BelongsTo
    {
        return $this->belongsTo(SmsVendor::class);
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
