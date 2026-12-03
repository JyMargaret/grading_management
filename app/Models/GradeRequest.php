<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeRequest extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'grade_id',
        'student_id',
        'type',
        'message',
        'status',
        'response',
        'resolved_by',
        'resolved_at',
    ];

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class, 'grade_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
