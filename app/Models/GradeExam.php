<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeExam extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'grade_id',
        'term',
        'exam_name',
        'score',
        'total',
    ];
}
