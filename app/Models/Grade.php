<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grade extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'student_id',
        'faculty_id',
        'period_id',
        'subject_code',
        'subject_title',
        'mt_exam',
        'mt_lab_project',
        'mt_assign_att',
        'mt_grade',
        'ft_exam',
        'ft_lab_project',
        'ft_assign_att',
        'ft_grade',
        'final_rating',
        'grade_point',
        'remarks',
        'status',
        'is_reopened',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(User::class, 'faculty_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'period_id');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(GradeQuiz::class, 'grade_id')->orderBy('id');
    }

    public function exams(): HasMany
    {
        return $this->hasMany(GradeExam::class, 'grade_id')->orderBy('id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(GradeAssignment::class, 'grade_id')->orderBy('id');
    }

    public function editRequests(): HasMany
    {
        return $this->hasMany(GradeEditRequest::class, 'grade_id')->orderByDesc('id');
    }

    public function isEditableByFaculty(): bool
    {
        if (!in_array($this->status, ['draft', 'rejected'], true)) {
            return false;
        }
        $isCurrent = (bool)($this->period?->is_current ?? false);
        return $isCurrent || (bool)$this->is_reopened;
    }
}
