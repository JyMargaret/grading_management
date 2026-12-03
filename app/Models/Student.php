<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'student_id',
        'first_name',
        'last_name',
        'course',
        'year_level',
    ];

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class, 'student_id');
    }
}
