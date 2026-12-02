<?php

namespace Tests\Unit;

use App\Services\PlanningSheet;
use PHPUnit\Framework\TestCase;

class PlanningCostTest extends TestCase
{
    public function test_blank_agreed_rate_does_not_become_one(): void
    {
        $this->assertSame(0.0, PlanningSheet::agreedAmount('10', '2', null));
        $this->assertSame(0.0, PlanningSheet::agreedAmount('10', '2', ''));
        $this->assertSame(0.0, PlanningSheet::agreedAmount('10', '2', '   '));
    }

    public function test_agreed_amount_uses_the_quotation_line_formula(): void
    {
        $this->assertSame(200.0, PlanningSheet::agreedAmount('10', '2', '10'));
        $this->assertSame(20.0, PlanningSheet::agreedAmount('~', '2', '10'));
        $this->assertSame(36.0, PlanningSheet::gstAmount(200, 18));
        $this->assertSame(0.0, PlanningSheet::gstAmount(200, 0));
    }

    public function test_wage_is_zero_until_days_and_rate_are_both_set(): void
    {
        $this->assertSame(0.0, PlanningSheet::wage(null, '500'));
        $this->assertSame(0.0, PlanningSheet::wage('3', ''));
        $this->assertSame(1500.0, PlanningSheet::wage('3', '500'));
    }
}
