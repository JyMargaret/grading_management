<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\AuditLog;
use App\Models\CourseAssignment;
use App\Models\Grade;
use App\Models\GradeComponent;
use App\Models\GradeRequest;
use App\Models\Student;
use App\Services\GradeCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $sfk = (int)(Auth::user()->student_fk ?? 0);
        $student = $sfk ? Student::find($sfk) : null;
        $currentPeriod = AcademicPeriod::where('is_current', 1)->first();

        // Enrolled subjects in the active semester + live workflow status (without leaking draft numbers)
        $enrolledCourses = collect();
        if ($sfk > 0 && $currentPeriod) {
            $assignments = CourseAssignment::with(['faculty', 'period'])
                ->where('period_id', $currentPeriod->id)
                ->whereHas('enrollments', fn ($q) => $q->where('student_id', $sfk))
                ->orderBy('subject_code')
                ->get();

            $activeGrades = Grade::where('student_id', $sfk)
                ->where('period_id', $currentPeriod->id)
                ->get()
                ->keyBy('subject_code');

            $enrolledCourses = $assignments->map(function (CourseAssignment $ca) use ($activeGrades) {
                $g = $activeGrades->get($ca->subject_code);
                $statusKey = $g?->status ?? 'enrolled';
                $statusLabel = match ($statusKey) {
                    'approved'  => 'Approved (Posted)',
                    'submitted' => 'Submitted for Dean Approval',
                    'rejected'  => 'Returned for Revision',
                    'draft'     => 'In Progress (Encoding)',
                    default     => 'Enrolled – Waiting for Grades',
                };
                return [
                    'course' => $ca,
                    'status_key' => $statusKey,
                    'status_label' => $statusLabel,
                ];
            });
        }

        // Approved grades across all semesters + full breakdown payloads
        $rows = Grade::with(['period', 'faculty', 'exams', 'quizzes', 'assignments'])
            ->where('student_id', $sfk)
            ->where('status', 'approved')
            ->get()
            ->sortBy(fn ($g) => sprintf('%s-%s-%s', $g->period?->school_year ?? '', $g->period?->semester ?? '', $g->subject_code))
            ->values();

        $allAssignments = CourseAssignment::whereIn('subject_code', $rows->pluck('subject_code')->unique()->all())
            ->get()
            ->keyBy(fn ($ca) => "{$ca->faculty_id}|{$ca->subject_code}|{$ca->period_id}");

        $breakdowns = [];
        foreach ($rows as $g) {
            $ca = $allAssignments->get("{$g->faculty_id}|{$g->subject_code}|{$g->period_id}");
            $cfg = GradeComponent::forAssignment($ca?->id ?? 0);

            $mtExams = $g->exams->where('term', 'MT')->values()->map(fn ($e) => [
                'name' => $e->exam_name,
                'score' => (float)$e->score,
                'total' => (float)$e->total,
            ])->all();
            $ftExams = $g->exams->where('term', 'FT')->values()->map(fn ($e) => [
                'name' => $e->exam_name,
                'score' => (float)$e->score,
                'total' => (float)$e->total,
            ])->all();
            $mtQuizzes = $g->quizzes->where('term', 'MT')->values()->map(fn ($q) => [
                'name' => $q->quiz_name,
                'score' => (float)$q->score,
                'total' => (float)$q->total,
            ])->all();
            $ftQuizzes = $g->quizzes->where('term', 'FT')->values()->map(fn ($q) => [
                'name' => $q->quiz_name,
                'score' => (float)$q->score,
                'total' => (float)$q->total,
            ])->all();
            $mtAssigns = $g->assignments->where('term', 'MT')->values()->map(fn ($a) => [
                'name' => $a->item_name,
                'score' => (float)$a->score,
            ])->all();
            $ftAssigns = $g->assignments->where('term', 'FT')->values()->map(fn ($a) => [
                'name' => $a->item_name,
                'score' => (float)$a->score,
            ])->all();

            $breakdowns[$g->id] = [
                'subject' => "{$g->subject_code} - {$g->subject_title}",
                'period' => $g->period ? "{$g->period->school_year} ({$g->period->semester} Sem)" : 'Unassigned period',
                'instructor' => $g->faculty?->full_name ?? '-',
                'components' => $cfg,
                'mt' => [
                    'exam' => (float)$g->mt_exam,
                    'quiz_avg' => GradeCalculator::avgPercentage(array_column($mtQuizzes, 'score'), array_column($mtQuizzes, 'total')),
                    'lab' => (float)$g->mt_lab_project,
                    'assign_avg' => (float)$g->mt_assign_att,
                    'grade' => (float)$g->mt_grade,
                    'exams' => $mtExams,
                    'quizzes' => $mtQuizzes,
                    'assigns' => $mtAssigns,
                ],
                'ft' => [
                    'exam' => (float)$g->ft_exam,
                    'quiz_avg' => GradeCalculator::avgPercentage(array_column($ftQuizzes, 'score'), array_column($ftQuizzes, 'total')),
                    'lab' => (float)$g->ft_lab_project,
                    'assign_avg' => (float)$g->ft_assign_att,
                    'grade' => (float)$g->ft_grade,
                    'exams' => $ftExams,
                    'quizzes' => $ftQuizzes,
                    'assigns' => $ftAssigns,
                ],
                'final_rating' => (float)$g->final_rating,
                'grade_point' => (float)$g->grade_point,
                'remarks' => $g->remarks,
            ];
        }

        $byPeriod = $rows->groupBy(function ($g) {
            return $g->period
                ? "{$g->period->school_year} - {$g->period->semester} Sem"
                : 'Unassigned period';
        });

        $requests = GradeRequest::with('grade')
            ->where('student_id', $sfk)
            ->orderByDesc('id')
            ->get();

        return view('student.index', compact(
            'student',
            'currentPeriod',
            'enrolledCourses',
            'rows',
            'byPeriod',
            'breakdowns',
            'requests'
        ));
    }

    public function storeRequest(Request $request): RedirectResponse
    {
        $sfk = (int)(Auth::user()->student_fk ?? 0);
        $gid = (int)$request->input('grade_id', 0);
        $type = $request->input('type') === 'correction' ? 'correction' : 'inquiry';
        $msg = trim((string)$request->input('message', ''));

        $owns = Grade::where('id', $gid)
            ->where('student_id', $sfk)
            ->where('status', 'approved')
            ->exists();

        if (!$owns || $msg === '') {
            return back()->with('err', 'Pick one of your grades and write a message.');
        }

        GradeRequest::create([
            'grade_id' => $gid,
            'student_id' => $sfk,
            'type' => $type,
            'message' => $msg,
        ]);

        AuditLog::record('request.create', "grade #$gid ($type)");
        return back()->with('ok', 'Your request was sent to the Administrator, Dean, and your Subject Teacher.');
    }
}
