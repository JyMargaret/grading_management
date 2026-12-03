<?php

namespace Tests\Unit;

use App\Services\GradeCalculator;
use PHPUnit\Framework\TestCase;

class GradeCalculatorTest extends TestCase
{
    public function test_passing_grade_is_60_percent_and_3_00(): void
    {
        $summary60 = GradeCalculator::summarize(60, 60);
        $this->assertSame(60.00, $summary60['final_rating']);
        $this->assertSame(3.00, $summary60['grade_point']);
        $this->assertSame('Passed', $summary60['remarks']);

        $summary59 = GradeCalculator::summarize(59.9, 59.9);
        $this->assertSame(59.90, $summary59['final_rating']);
        $this->assertSame(5.00, $summary59['grade_point']);
        $this->assertSame('Failed', $summary59['remarks']);
    }

    public function test_term_and_final_rating_weights(): void
    {
        // Exam 40% + Quiz 15% + Lab 40% + Assign 5%
        $mt = GradeCalculator::termGrade(80, 90, 70, 100);
        // 32 + 13.5 + 28 + 5 = 78.5
        $this->assertSame(78.50, $mt);

        $ft = GradeCalculator::termGrade(90, 80, 85, 100);
        // 36 + 12 + 34 + 5 = 87.0
        $this->assertSame(87.00, $ft);

        $summary = GradeCalculator::summarize($mt, $ft);
        // 78.5*0.4 + 87*0.6 = 31.4 + 52.2 = 83.6 -> GP 2.00
        $this->assertSame(83.60, $summary['final_rating']);
        $this->assertSame(2.00, $summary['grade_point']);
        $this->assertSame('Passed', $summary['remarks']);
    }

    public function test_custom_weights_calculation(): void
    {
        // Custom: Exam 50%, Quiz 20%, Lab 20%, Assign 10%
        $mt = GradeCalculator::termGrade(80, 70, 90, 60, 50, 20, 20, 10);
        // 40 + 14 + 18 + 6 = 78.00
        $this->assertSame(78.00, $mt);

        // Custom: MT 50%, FT 50%
        $summary = GradeCalculator::summarize($mt, 82, 50, 50);
        $this->assertSame(80.00, $summary['final_rating']);
        $this->assertSame(2.00, $summary['grade_point']);
        $this->assertSame('Passed', $summary['remarks']);
    }
}
