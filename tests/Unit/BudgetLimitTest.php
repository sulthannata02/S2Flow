<?php

namespace Tests\Unit;

use App\Models\BudgetLimit;
use App\Models\Wallet;
use PHPUnit\Framework\TestCase;

class BudgetLimitTest extends TestCase
{
    public function test_budget_limit_thresholds_and_currency_formatting(): void
    {
        $safe = new BudgetLimit(['limit_amount' => 1000000, 'spent_amount' => 500000]);
        $this->assertSame(50.0, $safe->usagePercentage());
        $this->assertSame(500000.0, $safe->remainingAmount());
        $this->assertFalse($safe->isWarning());
        $this->assertFalse($safe->isExceeded());
        $this->assertSame('safe', $safe->statusLevel());

        $warning = new BudgetLimit(['limit_amount' => 1000000, 'spent_amount' => 800000]);
        $this->assertSame(80.0, $warning->usagePercentage());
        $this->assertTrue($warning->isWarning());
        $this->assertFalse($warning->isExceeded());
        $this->assertSame('warning', $warning->statusLevel());

        $exceeded = new BudgetLimit(['limit_amount' => 1000000, 'spent_amount' => 1250000]);
        $this->assertSame(125.0, $exceeded->usagePercentage());
        $this->assertSame(0.0, $exceeded->remainingAmount());
        $this->assertFalse($exceeded->isWarning());
        $this->assertTrue($exceeded->isExceeded());
        $this->assertSame('exceeded', $exceeded->statusLevel());

        $this->assertSame('Rp 1.500.000', Wallet::formatCurrency(1500000, 'IDR'));
        $this->assertSame('$1,250.50', Wallet::formatCurrency(1250.5, 'USD'));
    }
}
