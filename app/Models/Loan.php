<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'user_id', 'borrowed_at', 'due_at', 'returned_at',
    'status', 'notes', 'processed_by', 'due_reminder_sent_at', 'overdue_notified_at',
])]
class Loan extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_RETURNED = 'returned';

    public const STATUS_LOST = 'lost';

    public const STATUS_CANCELLED = 'cancelled';

    protected function casts(): array
    {
        return [
            'borrowed_at' => 'date',
            'due_at' => 'date',
            'returned_at' => 'date',
            'due_reminder_sent_at' => 'datetime',
            'overdue_notified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(LoanItem::class);
    }

    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->active()->whereDate('due_at', '<', today());
    }

    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->due_at->lt(today());
    }

    public function lateDays(): int
    {
        $end = ($this->returned_at ?? today())->copy()->startOfDay();

        return max(0, (int) $this->due_at->copy()->startOfDay()->diffInDays($end, false));
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => $this->isOverdue() ? 'Terlambat' : 'Dipinjam',
            self::STATUS_RETURNED => 'Dikembalikan',
            self::STATUS_LOST => 'Hilang',
            default => 'Dibatalkan',
        };
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => $this->isOverdue() ? 'badge-danger' : 'badge-warning',
            self::STATUS_RETURNED => 'badge-success',
            self::STATUS_LOST => 'badge-danger',
            default => 'badge-muted',
        };
    }
}
