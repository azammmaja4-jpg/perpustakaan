<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id', 'book_id', 'reserved_at', 'expires_at',
    'status', 'fulfilled_at', 'notes',
])]
class BookReservation extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_FULFILLED = 'fulfilled';
    public const STATUS_CLAIMED = 'claimed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';

    protected function casts(): array
    {
        return [
            'reserved_at' => 'date',
            'expires_at' => 'date',
            'fulfilled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isFulfilled(): bool
    {
        return $this->status === self::STATUS_FULFILLED;
    }

    public function isClaimed(): bool
    {
        return $this->status === self::STATUS_CLAIMED;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => 'Aktif',
            self::STATUS_FULFILLED => 'Siap Diambil',
            self::STATUS_CLAIMED => 'Diklaim',
            self::STATUS_CANCELLED => 'Dibatalkan',
            self::STATUS_EXPIRED => 'Kedaluwarsa',
            default => $this->status,
        };
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => 'badge-warning',
            self::STATUS_FULFILLED => 'badge-success',
            self::STATUS_CLAIMED => 'badge-info',
            self::STATUS_CANCELLED => 'badge-muted',
            self::STATUS_EXPIRED => 'badge-danger',
            default => 'badge-muted',
        };
    }
}
