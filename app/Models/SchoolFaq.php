<?php

namespace App\Models;

use App\Enums\SchoolFaqAudience;
use App\Jobs\PushSchoolFaqsToAllSchools;
use App\Models\Concerns\HasActiveScope;
use App\Models\Concerns\HasOrderedScope;
use Database\Factories\SchoolFaqFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A frequently asked question about the School Management software, with
 * its answer (Markdown). Written only here and copied to every school, where
 * the admin panel shows every FAQ and the teacher panel only teacher ones.
 */
class SchoolFaq extends Model
{
    /** @use HasFactory<SchoolFaqFactory> */
    use HasActiveScope, HasFactory, HasOrderedScope;

    protected $fillable = [
        'category',
        'question',
        'answer',
        'audience',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'audience' => SchoolFaqAudience::class,
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Every change goes out to every school at once (queued, so saving stays
     * fast); the "সব স্কুলে পাঠান" button sends the list again by hand.
     */
    protected static function booted(): void
    {
        static::saved(fn () => PushSchoolFaqsToAllSchools::dispatch());
        static::deleted(fn () => PushSchoolFaqsToAllSchools::dispatch());
    }

    /**
     * The active FAQs in the shape a school's /api/central/faqs expects.
     *
     * @return list<array{id: int, category: string, question: string, answer: string, audience: string, sort_order: int}>
     */
    public static function payload(): array
    {
        return self::query()
            ->active()
            ->ordered()
            ->get()
            ->map(fn (self $faq): array => [
                'id' => $faq->id,
                'category' => $faq->category,
                'question' => $faq->question,
                'answer' => $faq->answer,
                'audience' => $faq->audience->value,
                'sort_order' => $faq->sort_order,
            ])
            ->all();
    }
}
