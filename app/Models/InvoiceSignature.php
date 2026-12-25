<?php

namespace App\Models;

use Database\Factories\InvoiceSignatureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A person who can sign invoices. An invoice copies the name, designation and
 * image when it is made, so changing or deleting a signature never alters an
 * invoice already made with it.
 */
#[Fillable(['name', 'designation', 'image', 'is_default', 'is_active'])]
class InvoiceSignature extends Model
{
    /** @use HasFactory<InvoiceSignatureFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Signature images are kept off the public disk: anyone with the link
     * could otherwise copy the signature.
     */
    public const IMAGE_DISK = 'local';

    public const IMAGE_DIRECTORY = 'invoice-signatures';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * There is at most one default, and an inactive signature is never it.
     */
    protected static function booted(): void
    {
        static::saving(function (InvoiceSignature $signature): void {
            if (! $signature->is_active) {
                $signature->is_default = false;
            }
        });

        static::saved(function (InvoiceSignature $signature): void {
            if ($signature->is_default) {
                static::query()->whereKeyNot($signature->getKey())->where('is_default', true)->update(['is_default' => false]);
            }
        });
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * The signature a new invoice starts with, if one is marked default.
     */
    public static function defaultId(): ?int
    {
        return static::query()->active()->where('is_default', true)->value('id');
    }

    /**
     * Active signatures to choose from, plus the one an invoice already uses
     * even if it has since been turned off or deleted.
     *
     * @return array<int, string>
     */
    public static function options(?int $currentId = null): array
    {
        return static::withTrashed()
            ->where(fn (Builder $query) => $query->where('is_active', true)->whereNull('deleted_at'))
            ->when($currentId !== null, fn (Builder $query) => $query->orWhere('id', $currentId))
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (InvoiceSignature $signature): array => [
                $signature->id => collect([$signature->name, $signature->designation])->filter()->implode(' - '),
            ])
            ->all();
    }
}
