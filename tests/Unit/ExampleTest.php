<?php

namespace Tests\Unit;

use App\Services\AttendancePolicy;
use PHPUnit\Framework\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_that_true_is_true(): void
    {
        $this->assertTrue(true);
    }

    public function test_every_450_late_minutes_becomes_one_absence_day(): void
    {
        $policy = new AttendancePolicy;

        $this->assertSame(0, $policy->absenceDays(449));
        $this->assertSame(1, $policy->absenceDays(450));
        $this->assertSame(1, $policy->absenceDays(899));
        $this->assertSame(2, $policy->absenceDays(900));
        $this->assertSame(20, $policy->remainingMinutes(470));
    }
}
