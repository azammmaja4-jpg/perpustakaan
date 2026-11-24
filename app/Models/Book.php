<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'category_id', 'title', 'slug', 'author', 'isbn', 'publisher', 'publish_year',
    'price', 'stock', 'available_stock', 'cover_url', 'description',
    'reference_url', 'status',
])]
class Book extends Model
{
    use SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_LOST = 'lost';

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
            'available_stock' => 'integer',
            'publish_year' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function loanItems(): HasMany
    {
        return $this->hasMany(LoanItem::class);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
                ->orWhere('author', 'like', "%{$term}%")
                ->orWhere('isbn', 'like', "%{$term}%");
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->active()->where('available_stock', '>', 0);
    }

    public static function makeSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'buku';
        $slug = $base;
        $i = 2;

        while (static::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function availabilityLabel(): string
    {
        if ($this->status === self::STATUS_INACTIVE) {
            return 'Tidak aktif';
        }

        if ($this->status === self::STATUS_LOST) {
            return 'Hilang';
        }

        if ($this->available_stock > 0) {
            return 'Tersedia';
        }

        return $this->stock > 0 ? 'Sedang dipinjam' : 'Stok habis';
    }

    public function availabilityClass(): string
    {
        return match ($this->availabilityLabel()) {
            'Tersedia' => 'badge-success',
            'Sedang dipinjam' => 'badge-warning',
            'Hilang' => 'badge-danger',
            default => 'badge-muted',
        };
    }

    public function coverUrl(): ?string
    {
        if (! $this->cover_url) {
            return null;
        }

        return str_starts_with($this->cover_url, 'http') ? $this->cover_url : asset('storage/'.$this->cover_url);
    }
}
