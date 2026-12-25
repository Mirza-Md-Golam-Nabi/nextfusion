<?php

namespace App\Models;

use App\Models\Concerns\HasActiveScope;
use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class School extends Model
{
    /** @use HasFactory<SchoolFactory> */
    use HasActiveScope, HasFactory;

    protected $fillable = [
        'name',
        'school_code',
        'base_url',
        'secret',
        'is_active',
        'sms_rate_per_sms',
        'rate_per_student',
        'billing_contact_person',
        'billing_phone',
        'billing_email',
        'billing_address',
    ];

    protected $hidden = [
        'secret',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'secret' => 'encrypted',
            'is_active' => 'boolean',
            'sms_rate_per_sms' => 'decimal:4',
            'rate_per_student' => 'decimal:2',
        ];
    }

    /**
     * Every school gets its own code and secret the moment it is added, so
     * they can be copied straight into that school's .env.
     */
    protected static function booted(): void
    {
        static::creating(function (School $school): void {
            if (blank($school->school_code)) {
                $school->school_code = self::generateCode();
            }

            if (blank($school->secret)) {
                $school->secret = self::generateSecret();
            }
        });
    }

    public static function generateSecret(): string
    {
        return Str::random(48);
    }

    /**
     * Swap in a fresh secret. The old one stops verifying immediately, in
     * both directions, until the school's .env carries the new one.
     */
    public function regenerateSecret(): void
    {
        $this->update(['secret' => self::generateSecret()]);
    }

    public static function generateCode(): string
    {
        do {
            $code = 'SCH-'.Str::upper(Str::random(8));
        } while (self::where('school_code', $code)->exists());

        return $code;
    }

    // Relationships
    public function reports(): HasMany
    {
        return $this->hasMany(SchoolStudentReport::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SchoolInvoice::class);
    }

    /**
     * The student count this school reported for one month, if any.
     */
    public function reportFor(int $year, int $month): ?SchoolStudentReport
    {
        return $this->reports()
            ->where('report_year', $year)
            ->where('report_month', $month)
            ->first();
    }

    public function latestReport(): HasOne
    {
        return $this->hasOne(SchoolStudentReport::class)->latestOfMany('reported_at');
    }

    // Scopes
    /**
     * Active schools with a base URL - the ones that can be pushed to or
     * pulled from.
     */
    public function scopeReachable(Builder $query): void
    {
        $query->active()->whereNotNull('base_url')->where('base_url', '!=', '');
    }

    /**
     * Active schools with no report inside the expected window — the same
     * schools isStale() flags, as a query.
     */
    public function scopeOverdue(Builder $query): void
    {
        $query
            ->active()
            ->whereDoesntHave('reports', fn (Builder $query) => $query
                ->where('reported_at', '>=', now()->subDays(config('schools.stale_after_days'))));
    }

    public function hasBaseUrl(): bool
    {
        return filled($this->base_url);
    }

    /**
     * True when the school has never reported, or not within the expected window.
     */
    public function isStale(): bool
    {
        $lastReportedAt = $this->latestReport?->reported_at;

        return $lastReportedAt === null
            || $lastReportedAt->lt(now()->subDays(config('schools.stale_after_days')));
    }

    /**
     * The three lines to paste into this school's .env.
     *
     * @return array<string, string>
     */
    public function envValues(): array
    {
        return [
            'CENTRAL_URL' => rtrim((string) config('app.url'), '/'),
            'CENTRAL_SCHOOL_ID' => $this->school_code,
            'CENTRAL_SECRET' => (string) $this->secret,
        ];
    }
}
