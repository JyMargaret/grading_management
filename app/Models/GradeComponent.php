<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeComponent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'assignment_id',
        'name',
        'weight',
    ];

    public const DEFAULTS = [
        'mt_weight' => ['label' => 'Midterm', 'weight' => 40.00],
        'ft_weight' => ['label' => 'Final Term', 'weight' => 60.00],
        'mt_exam'   => ['label' => 'MT Exam', 'weight' => 40.00],
        'mt_quiz'   => ['label' => 'MT Quiz', 'weight' => 15.00],
        'mt_lab'    => ['label' => 'MT Lab/Proj', 'weight' => 40.00],
        'mt_assign' => ['label' => 'MT Assign', 'weight' => 5.00],
        'ft_exam'   => ['label' => 'FT Exam', 'weight' => 40.00],
        'ft_quiz'   => ['label' => 'FT Quiz', 'weight' => 15.00],
        'ft_lab'    => ['label' => 'FT Lab/Proj', 'weight' => 40.00],
        'ft_assign' => ['label' => 'FT Assign', 'weight' => 5.00],
    ];

    public static function forAssignment(int $assignmentId): array
    {
        $cfg = self::DEFAULTS;
        if ($assignmentId <= 0) {
            return $cfg;
        }

        $rows = static::where('assignment_id', $assignmentId)->orderBy('id')->get();
        foreach ($rows as $row) {
            $raw = (string)$row->name;
            if (str_contains($raw, '|')) {
                [$key, $label] = explode('|', $raw, 2);
                if (isset($cfg[$key])) {
                    $cfg[$key] = [
                        'label' => trim($label) !== '' ? trim($label) : $cfg[$key]['label'],
                        'weight' => round((float)$row->weight, 2),
                    ];
                }
            }
        }

        return $cfg;
    }
}
