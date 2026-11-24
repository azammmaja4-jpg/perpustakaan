<?php

namespace App\Services;

use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class FineCalculationService
{
    public const LATE_RATE_PER_DAY = 3000;

    public function lateRate(): int
    {
        return self::LATE_RATE_PER_DAY;
    }

    public function lateDays(Loan $loan, ?Carbon $returnedAt = null): int
    {
        $end = ($returnedAt ?? $loan->returned_at ?? today())->copy()->startOfDay();

        return max(0, (int) $loan->due_at->copy()->startOfDay()->diffInDays($end, false));
    }

    /**
     * Late fines only apply to regular users. VVIP members are exempt.
     */
    public function calculateLateFine(Loan $loan, ?Carbon $returnedAt = null): array
    {
        $days = $this->lateDays($loan, $returnedAt);
        $user = $loan->user;

        if ($days === 0 || $user?->isVvip()) {
            return ['days' => $days, 'amount' => 0.0, 'waived' => $days > 0];
        }

        return ['days' => $days, 'amount' => (float) ($days * self::LATE_RATE_PER_DAY), 'waived' => false];
    }

    /**
     * Persist a late fine exactly once per loan item.
     */
    public function persistLateFine(Loan $loan, ?Carbon $returnedAt = null): ?Fine
    {
        $calculation = $this->calculateLateFine($loan, $returnedAt);

        if ($calculation['amount'] <= 0) {
            return null;
        }

        $itemId = $loan->items()->value('id');

        if (! $itemId) {
            return null;
        }

        return Fine::firstOrCreate(
            [
                'loan_item_id' => $itemId,
                'type' => Fine::TYPE_LATE,
            ],
            [
                'user_id' => $loan->user_id,
                'loan_id' => $loan->id,
                'days_late' => $calculation['days'],
                'amount' => $calculation['amount'],
                'status' => Fine::STATUS_UNPAID,
            ],
        );
    }

    /**
     * Lost compensation always uses the price snapshot captured at borrow time.
     */
    public function persistLostFine(Loan $loan, int $loanItemId): Fine
    {
        $item = $loan->items()->findOrFail($loanItemId);

        return Fine::firstOrCreate(
            [
                'loan_item_id' => $item->id,
                'type' => Fine::TYPE_LOST,
            ],
            [
                'user_id' => $loan->user_id,
                'loan_id' => $loan->id,
                'days_late' => 0,
                'amount' => (float) $item->price_snapshot,
                'status' => Fine::STATUS_UNPAID,
            ],
        );
    }

    /**
     * Live running fines for active loans (never persisted on page load).
     *
     * @return Collection<int, array{loan: Loan, days: int, amount: float, waived: bool}>
     */
    public function runningFinesFor(User $user): Collection
    {
        $loans = $user->loans()
            ->active()
            ->overdue()
            ->with(['items.book'])
            ->get();

        return $loans->map(function (Loan $loan) {
            $calculation = $this->calculateLateFine($loan);

            return [
                'loan' => $loan,
                'days' => $calculation['days'],
                'amount' => $calculation['amount'],
                'waived' => $calculation['waived'],
            ];
        });
    }

    public function runningTotalFor(User $user): float
    {
        return (float) $this->runningFinesFor($user)->sum('amount');
    }

    public function unpaidTotalFor(User $user): float
    {
        return (float) $user->fines()->unpaid()->sum('amount');
    }
}
