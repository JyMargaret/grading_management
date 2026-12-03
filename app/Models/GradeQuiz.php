<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeQuiz extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'grade_id',
        'term',
        'quiz_name',
        'score',
        'total',
    ];
}
