<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class User extends Authenticatable
{
    public $timestamps = false;

    protected $fillable = [
        'username',
        'password_hash',
        'full_name',
        'role',
        'department',
        'student_fk',
        'is_active',
    ];

    protected $hidden = [
        'password_hash',
        'password_plain',
    ];

    public const ROLE_LABELS = [
        'admin'   => 'Administrator',
        'dean'    => 'Dean / Department Head',
        'faculty' => 'Faculty / Instructor',
        'student' => 'Student',
    ];

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): string
    {
        return (string)$this->password_hash;
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_fk');
    }

    public function homeRoute(): string
    {
        return match ($this->role) {
            'admin'   => 'admin.dashboard',
            'dean'    => 'dean.dashboard',
            'faculty' => 'faculty.dashboard',
            'student' => 'student.dashboard',
            default   => 'login',
        };
    }
}
