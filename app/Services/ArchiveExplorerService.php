<?php

namespace App\Services;

use App\Models\CourseAssignment;
use App\Models\Grade;
use App\Models\GradeComponent;
use App\Models\GradeEditRequest;
use App\Models\GradeRequest;
use Illuminate\Http\Request;

class ArchiveExplorerService
{
    public static function build(Request $request, ?int $facultyId = null): array
    {
        $allArchived = CourseAssignment::with(['period', 'faculty', 'students'])
            ->whereHas('period', fn ($q) => $q->where('is_current', 0))
            ->when($facultyId !== null, fn ($q) => $q->where('faculty_id', $facultyId))
            ->get()
            ->sortByDesc(fn ($c) => sprintf('%s-%s-%s', $c->period?->school_year ?? '', $c->period?->semester ?? '', $c->subject_code))
            ->values();

        $fileId = (int)$request->query('file', 0);
        $periodId = (int)$request->query('period_id', 0);
        $year = trim((string)$request->query('year', ''));
        $search = trim((string)$request->query('q', ''));
        $viewMode = $request->query('view', 'grid') === 'list' ? 'list' : 'grid';

        $selectedFile = $fileId ? $allArchived->firstWhere('id', $fileId) : null;
        if ($selectedFile) {
            $periodId = (int)$selectedFile->period_id;
            $year = (string)($selectedFile->period?->school_year ?? '');
        }

        $periods = $allArchived->pluck('period')->filter()->unique('id')->values();
        $selectedPeriod = $periodId ? $periods->firstWhere('id', $periodId) : null;
        if ($selectedPeriod && $year === '') {
            $year = (string)$selectedPeriod->school_year;
        }

        $years = $allArchived
            ->groupBy(fn ($c) => $c->period?->school_year ?? 'Unknown')
            ->map(function ($items, $sy) {
                return [
                    'year' => $sy,
                    'semesters' => $items->pluck('period_id')->unique()->count(),
                    'files' => $items->count(),
                    'students' => $items->sum(fn ($c) => $c->students->count()),
                ];
            })
            ->sortKeysDesc()
            ->values();

        $selectedYear = ($year !== '' && $years->contains('year', $year)) ? $year : null;

        $semesters = collect();
        if ($selectedYear !== null) {
            $semesters = $allArchived
                ->filter(fn ($c) => ($c->period?->school_year ?? '') === $selectedYear)
                ->groupBy('period_id')
                ->map(function ($items) {
                    $period = $items->first()->period;
                    return [
                        'period' => $period,
                        'files' => $items->count(),
                        'students' => $items->sum(fn ($c) => $c->students->count()),
                    ];
                })
                ->values();
        }

        $files = collect();
        if ($selectedPeriod) {
            $periodCourses = $allArchived->where('period_id', $selectedPeriod->id)->values();
            $files = $periodCourses->map(function (CourseAssignment $ca) {
                $grades = Grade::where('faculty_id', $ca->faculty_id)
                    ->where('subject_code', $ca->subject_code)
                    ->where('period_id', $ca->period_id)
                    ->get();

                $safeName = preg_replace('/[^A-Za-z0-9]+/', '_', "{$ca->subject_code}_{$ca->subject_title}");
                return [
                    'course' => $ca,
                    'filename' => trim($safeName, '_') . '.xls',
                    'enrolled_count' => $ca->students->count(),
                    'graded_count' => $grades->count(),
                    'reopened_count' => $grades->where('is_reopened', 1)->count(),
                ];
            });
        } elseif ($search !== '') {
            $needle = mb_strtolower($search);
            $files = $allArchived->filter(function (CourseAssignment $ca) use ($needle) {
                return str_contains(mb_strtolower($ca->subject_code), $needle)
                    || str_contains(mb_strtolower($ca->subject_title), $needle)
                    || str_contains(mb_strtolower((string)($ca->faculty?->full_name ?? '')), $needle)
                    || str_contains(mb_strtolower((string)($ca->period?->school_year ?? '')), $needle);
            })->map(function (CourseAssignment $ca) {
                $safeName = preg_replace('/[^A-Za-z0-9]+/', '_', "{$ca->subject_code}_{$ca->subject_title}");
                return [
                    'course' => $ca,
                    'filename' => trim($safeName, '_') . '.xls',
                    'enrolled_count' => $ca->students->count(),
                    'graded_count' => Grade::where('faculty_id', $ca->faculty_id)
                        ->where('subject_code', $ca->subject_code)
                        ->where('period_id', $ca->period_id)->count(),
                    'reopened_count' => Grade::where('faculty_id', $ca->faculty_id)
                        ->where('subject_code', $ca->subject_code)
                        ->where('period_id', $ca->period_id)
                        ->where('is_reopened', 1)->count(),
                ];
            })->values();
        }

        $fileGrades = collect();
        $fileComponents = GradeComponent::DEFAULTS;
        if ($selectedFile) {
            $fileGrades = Grade::with(['quizzes', 'assignments'])
                ->where('faculty_id', $selectedFile->faculty_id)
                ->where('subject_code', $selectedFile->subject_code)
                ->where('period_id', $selectedFile->period_id)
                ->get()
                ->keyBy('student_id');
            $fileComponents = GradeComponent::forAssignment($selectedFile->id);
        }

        $pendingEditGradeIds = $facultyId !== null
            ? GradeEditRequest::where('faculty_id', $facultyId)->where('status', 'pending')->pluck('grade_id')->all()
            : [];

        $complaints = GradeRequest::with(['student', 'grade.period'])
            ->whereHas('grade', function ($q) use ($facultyId) {
                $q->whereHas('period', fn ($p) => $p->where('is_current', 0));
                if ($facultyId !== null) {
                    $q->where('faculty_id', $facultyId);
                }
            })
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return compact(
            'years',
            'selectedYear',
            'semesters',
            'selectedPeriod',
            'files',
            'selectedFile',
            'fileGrades',
            'fileComponents',
            'pendingEditGradeIds',
            'complaints',
            'search',
            'viewMode'
        );
    }
}
