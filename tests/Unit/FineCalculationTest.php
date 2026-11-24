<?php

namespace Tests\Unit;

use App\Models\Loan;
use App\Models\User;
use App\Services\FineCalculationService;
use Tests\TestCase;

class FineCalculationTest extends TestCase
{
    public function test_late_days_are_calculated_from_due_date(): void
    {
        $loan = new Loan([
            'due_at' => today()->subDays(3),
            'status' => Loan::STATUS_ACTIVE,
        ]);

        $this->assertSame(3, $loan->lateDays());
    }

    public function test_regular_member_late_fine_uses_three_thousand_per_day(): void
    {
        $user = new User(['role' => User::ROLE_USER]);
        $loan = new Loan([
            'due_at' => today()->subDays(4),
            'status' => Loan::STATUS_ACTIVE,
        ]);
        $loan->setRelation('user', $user);

        $calculation = (new FineCalculationService())->calculateLateFine($loan);

        $this->assertSame(4, $calculation['days']);
        $this->assertSame(12000.0, $calculation['amount']);
        $this->assertFalse($calculation['waived']);
    }

    public function test_vvip_late_fine_is_waived(): void
    {
        $user = new User(['role' => User::ROLE_VVIP]);
        $loan = new Loan([
            'due_at' => today()->subDays(6),
            'status' => Loan::STATUS_ACTIVE,
        ]);
        $loan->setRelation('user', $user);

        $calculation = (new FineCalculationService())->calculateLateFine($loan);

        $this->assertSame(6, $calculation['days']);
        $this->assertSame(0.0, $calculation['amount']);
        $this->assertTrue($calculation['waived']);
    }

    public function test_borrow_limits_match_membership_rules(): void
    {
        $this->assertSame(2, (new User(['role' => User::ROLE_USER]))->borrowLimit());
        $this->assertSame(5, (new User(['role' => User::ROLE_VVIP]))->borrowLimit());
        $this->assertSame(99, (new User(['role' => User::ROLE_ADMIN]))->borrowLimit());
    }
}
