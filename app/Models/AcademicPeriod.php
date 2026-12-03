<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicPeriod extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'school_year',
        'semester',
        'is_current',
    ];
}
