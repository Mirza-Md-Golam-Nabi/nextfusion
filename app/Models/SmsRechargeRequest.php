<?php

namespace App\Models;

use App\Enums\SmsRechargeRequestStatus;
use Database\Factories\SmsRechargeRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsRechargeRequest extends Model
{
    /** @use HasFactory<SmsRechargeRequestFactory> */
    use HasFactory;

    /**
     * The most taka one recharge can be asked for or credited.
     */
    public const MAX_AMOUNT = 10000000;

    protected $fillable = [
        'school_id',
        'school_request_id',
        'amount',
        'rate_per_sms',
        'estimated_sms',
        'note',
        'requested_by',
        'requested_at',
        'status',
        'credited_amount',
        'credited_at',
        'credited_by',
    ];

    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'school_request_id' => 'integer',
            'amount' => 'decimal:2',
            'rate_per_sms' => 'decimal:4',
            'estimated_sms' => 'integer',
            'requested_by' => 'array',
            'requested_at' => 'datetime',
            'status' => SmsRechargeRequestStatus::class,
            'credited_amount' => 'decimal:2',
            'credited_at' => 'datetime',
        ];
    }

    /**
     * The reference sent with the credit, so the school never adds the same
     * recharge twice even if the credit request is retried.
     */
    public function creditReference(): string
    {
        return "central-recharge-{$this->id}";
    }

    public function isPending(): bool
    {
        return $this->status === SmsRechargeRequestStatus::Pending;
    }

    // Relationships
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function creditedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'credited_by');
    }
}
