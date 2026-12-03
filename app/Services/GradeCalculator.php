<?php

namespace App\Services;

class GradeCalculator
{
    public const PASSING_PERCENT = 60.00;
    public const PASSING_GP = 3.00;

    public static function clamp100(float|int|string|null $value): float
    {
        return min(100.0, max(0.0, (float)($value ?? 0)));
    }

    /**
     * Average percentage across itemized scores.
     * When $totals is provided, each item is (score / max(1, total)) * 100.
     */
    public static function avgPercentage(array $scores, ?array $totals = null): float
    {
        $sum = 0.0;
        $count = 0;

        foreach ($scores as $i => $score) {
            if ($score === '' || $score === null) {
                continue;
            }
            if ($totals !== null) {
                $total = max(1.0, (float)($totals[$i] ?? 1));
                $sum += self::clamp100(((float)$score / $total) * 100.0);
            } else {
                $sum += self::clamp100((float)$score);
            }
            $count++;
        }

        return $count > 0 ? round($sum / $count, 2) : 0.0;
    }

    /**
     * Term grade with configurable weights (defaults: Exam 40%, Quizzes 15%, Lab/Proj 40%, Assign 5%).
     */
    public static function termGrade(
        float $exam,
        float $quiz,
        float $lab,
        float $assign,
        float $wExam = 40.0,
        float $wQuiz = 15.0,
        float $wLab = 40.0,
        float $wAssign = 5.0
    ): float {
        return round(
            (self::clamp100($exam) * ($wExam / 100.0)) +
            (self::clamp100($quiz) * ($wQuiz / 100.0)) +
            (self::clamp100($lab) * ($wLab / 100.0)) +
            (self::clamp100($assign) * ($wAssign / 100.0)),
            2
        );
    }

    /**
     * Philippine college grade point scale with 60% (3.00) passing threshold.
     */
    public static function gradePoint(float $rating): float
    {
        $scale = [
            [97.50, 1.00],
            [94.00, 1.25],
            [90.00, 1.50],
            [85.00, 1.75],
            [80.00, 2.00],
            [75.00, 2.25],
            [70.00, 2.50],
            [65.00, 2.75],
            [60.00, 3.00],
        ];

        foreach ($scale as [$min, $gp]) {
            if ($rating >= $min) {
                return $gp;
            }
        }

        return 5.00;
    }

    public static function summarize(float $midterm, float $finalTerm, float $mtWeight = 40.0, float $ftWeight = 60.0): array
    {
        $midterm = round(self::clamp100($midterm), 2);
        $finalTerm = round(self::clamp100($finalTerm), 2);
        $finalRating = round(($midterm * ($mtWeight / 100.0)) + ($finalTerm * ($ftWeight / 100.0)), 2);
        $gradePoint = self::gradePoint($finalRating);
        $remarks = ($finalRating >= self::PASSING_PERCENT && $gradePoint <= self::PASSING_GP)
            ? 'Passed'
            : 'Failed';

        return [
            'mt_grade' => $midterm,
            'ft_grade' => $finalTerm,
            'final_rating' => $finalRating,
            'grade_point' => $gradePoint,
            'remarks' => $remarks,
        ];
    }
}
