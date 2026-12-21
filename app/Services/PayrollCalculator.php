<?php

namespace App\Services;

use App\Models\PayrollItem;

class PayrollCalculator
{
    public function calculate(array $values): array
    {
        $baseSalary = max(0, (int) ($values['base_salary'] ?? 0));
        $fixedAllowance = max(0, (int) ($values['fixed_allowance'] ?? 0));
        $variableAllowance = max(0, (int) ($values['variable_allowance'] ?? 0));
        $overtimeRate = max(0, (int) ($values['overtime_hourly_rate'] ?? 0));
        $overtimeHours = max(0, (float) ($values['overtime_hours'] ?? 0));
        $lateMinutes = max(0, (int) ($values['late_minutes'] ?? 0));
        $lateRate = max(0, (int) ($values['late_penalty_per_minute'] ?? 0));

        $overtimePay = (int) round($overtimeHours * $overtimeRate);
        $gross = $baseSalary + $fixedAllowance + $variableAllowance + $overtimePay;
        $pph21 = $this->percentage($gross, $values['pph21_rate'] ?? 0);
        $bpjsHealth = $this->percentage($baseSalary + $fixedAllowance, $values['bpjs_health_rate'] ?? 0);
        $bpjsEmployment = $this->percentage($baseSalary + $fixedAllowance, $values['bpjs_employment_rate'] ?? 0);
        $lateDeduction = $lateMinutes * $lateRate;
        $otherDeduction = max(0, (int) ($values['other_deduction'] ?? 0));
        $totalDeduction = $pph21 + $bpjsHealth + $bpjsEmployment + $lateDeduction + $otherDeduction;

        return [
            'overtime_pay' => $overtimePay,
            'pph21_deduction' => $pph21,
            'bpjs_health_deduction' => $bpjsHealth,
            'bpjs_employment_deduction' => $bpjsEmployment,
            'late_deduction' => $lateDeduction,
            'gross_salary' => $gross,
            'total_deduction' => $totalDeduction,
            'net_salary' => max(0, $gross - $totalDeduction),
        ];
    }

    public function recalculate(PayrollItem $item): PayrollItem
    {
        $item->fill($this->calculate($item->toArray()))->save();

        return $item;
    }

    private function percentage(int $amount, mixed $rate): int
    {
        return (int) round($amount * max(0, (float) $rate) / 100);
    }
}
