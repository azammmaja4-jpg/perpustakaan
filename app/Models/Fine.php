<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'loan_id', 'loan_item_id', 'type', 'days_late', 'amount',
    'status', 'paid_at', 'verified_by', 'notes',
])]
class Fine extends Model
{
    public const TYPE_LATE = 'late';

    public const TYPE_LOST = 'lost';

    public const STATUS_UNPAID = 'unpaid';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_WAIVED = 'waived';

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'days_late' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function loanItem(): BelongsTo
    {
        return $this->belongsTo(LoanItem::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FinePayment::class);
    }

    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_UNPAID, self::STATUS_PENDING]);
    }

    public function typeLabel(): string
    {
        return $this->type === self::TYPE_LOST ? 'Ganti rugi buku hilang' : 'Denda keterlambatan';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PAID => 'Lunas',
            self::STATUS_PENDING => 'Menunggu verifikasi',
            self::STATUS_WAIVED => 'Dibebaskan',
            default => 'Belum dibayar',
        };
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            self::STATUS_PAID => 'badge-success',
            self::STATUS_PENDING => 'badge-warning',
            self::STATUS_WAIVED => 'badge-info',
            default => 'badge-danger',
        };
    }
}
