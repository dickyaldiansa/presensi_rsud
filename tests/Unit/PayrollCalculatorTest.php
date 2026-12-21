<?php

namespace Tests\Unit;

use App\Services\PayrollCalculator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class PayrollCalculatorTest extends TestCase
{
    #[Test]
    public function it_calculates_income_deductions_and_take_home_pay_in_rupiah(): void
    {
        $result = (new PayrollCalculator)->calculate([
            'base_salary' => 5_000_000,
            'fixed_allowance' => 1_000_000,
            'variable_allowance' => 500_000,
            'overtime_hourly_rate' => 25_000,
            'overtime_hours' => 10,
            'pph21_rate' => 5,
            'bpjs_health_rate' => 1,
            'bpjs_employment_rate' => 2,
            'late_minutes' => 15,
            'late_penalty_per_minute' => 1_000,
            'other_deduction' => 50_000,
        ]);

        $this->assertSame(250_000, $result['overtime_pay']);
        $this->assertSame(6_750_000, $result['gross_salary']);
        $this->assertSame(337_500, $result['pph21_deduction']);
        $this->assertSame(60_000, $result['bpjs_health_deduction']);
        $this->assertSame(120_000, $result['bpjs_employment_deduction']);
        $this->assertSame(15_000, $result['late_deduction']);
        $this->assertSame(582_500, $result['total_deduction']);
        $this->assertSame(6_167_500, $result['net_salary']);
    }
}
