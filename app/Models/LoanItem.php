<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['loan_id', 'book_id', 'title_snapshot', 'price_snapshot', 'status', 'returned_at'])]
class LoanItem extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_RETURNED = 'returned';

    public const STATUS_LOST = 'lost';

    protected function casts(): array
    {
        return [
            'price_snapshot' => 'decimal:2',
            'returned_at' => 'date',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function lateFine(): HasOne
    {
        return $this->hasOne(Fine::class)->where('type', Fine::TYPE_LATE);
    }

    public function lostFine(): HasOne
    {
        return $this->hasOne(Fine::class)->where('type', Fine::TYPE_LOST);
    }
}
