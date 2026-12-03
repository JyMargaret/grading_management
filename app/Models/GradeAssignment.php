<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeAssignment extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'grade_id',
        'term',
        'item_name',
        'score',
    ];
}
