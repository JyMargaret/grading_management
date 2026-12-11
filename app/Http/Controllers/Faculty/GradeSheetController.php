<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CourseAssignment;
use App\Models\CourseEnrollment;
use App\Models\Grade;
use App\Models\GradeAssignment;
use App\Models\GradeComponent;
use App\Models\GradeEditRequest;
use App\Models\GradeExam;
use App\Models\GradeQuiz;
use App\Models\Student;
use App\Services\ExcelWorkbookExporter;
use App\Services\GradeCalculator;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GradeSheetController extends Controller
{
    public function index(Request $request): View
    {
        $me = (int)Auth::id();

        $activeCourses = CourseAssignment::with('period')
            ->where('faculty_id', $me)
            ->whereHas('period', fn ($q) => $q->where('is_current', 1))
            ->orderBy('subject_code')
            ->get();

        $allMyCourses = CourseAssignment::with('period')
            ->where('faculty_id', $me)
            ->get()
            ->sortByDesc(fn ($c) => ($c->period?->is_current ? '1_' : '0_') . ($c->period?->school_year ?? '') . '_' . $c->subject_code)
            ->values();

        $requestedId = (int)$request->query('assignment_id', 0);
        $selectedCourse = $requestedId
            ? $allMyCourses->firstWhere('id', $requestedId)
            : ($activeCourses->first() ?? $allMyCourses->first());

        $isArchived = $selectedCourse ? !($selectedCourse->period?->is_current ?? false) : false;

        $enrolledStudents = $selectedCourse
            ? $selectedCourse->students()->get()
            : collect();

        $enrolledIds = $enrolledStudents->pluck('id')->all();
        $availableStudents = Student::when(!empty($enrolledIds), fn ($q) => $q->whereNotIn('id', $enrolledIds))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $gradesByStudent = collect();
        if ($selectedCourse) {
            $gradesByStudent = Grade::with(['exams', 'quizzes', 'assignments', 'period'])
                ->where('faculty_id', $me)
                ->where('subject_code', $selectedCourse->subject_code)
                ->where('period_id', $selectedCourse->period_id)
                ->get()
                ->keyBy('student_id');
        }

        $pendingEditGradeIds = GradeEditRequest::where('faculty_id', $me)
            ->where('status', 'pending')
            ->pluck('grade_id')
            ->all();

        $sheetRows = $enrolledStudents->map(function (Student $student) use ($gradesByStudent, $isArchived, $pendingEditGradeIds) {
            /** @var Grade|null $grade */
            $grade = $gradesByStudent->get($student->id);

            $canEdit = $isArchived
                ? ($grade !== null && in_array($grade->status, ['draft', 'rejected'], true) && (bool)$grade->is_reopened)
                : ($grade === null || in_array($grade->status, ['draft', 'rejected'], true));

            $locked = !$canEdit;

            $mtExams = $grade ? $grade->exams->where('term', 'MT')->values()->map(fn ($e) => [
                'name' => $e->exam_name,
                'score' => (float)$e->score,
                'total' => (float)$e->total,
            ])->all() : [];

            $ftExams = $grade ? $grade->exams->where('term', 'FT')->values()->map(fn ($e) => [
                'name' => $e->exam_name,
                'score' => (float)$e->score,
                'total' => (float)$e->total,
            ])->all() : [];

            $mtQuizzes = $grade ? $grade->quizzes->where('term', 'MT')->values()->map(fn ($q) => [
                'name' => $q->quiz_name,
                'score' => (float)$q->score,
                'total' => (float)$q->total,
            ])->all() : [];

            $ftQuizzes = $grade ? $grade->quizzes->where('term', 'FT')->values()->map(fn ($q) => [
                'name' => $q->quiz_name,
                'score' => (float)$q->score,
                'total' => (float)$q->total,
            ])->all() : [];

            $mtAssigns = $grade ? $grade->assignments->where('term', 'MT')->values()->map(fn ($a) => [
                'name' => $a->item_name,
                'score' => (float)$a->score,
            ])->all() : [];

            $ftAssigns = $grade ? $grade->assignments->where('term', 'FT')->values()->map(fn ($a) => [
                'name' => $a->item_name,
                'score' => (float)$a->score,
            ])->all() : [];

            $mtExamPct = count($mtExams)
                ? GradeCalculator::avgPercentage(array_column($mtExams, 'score'), array_column($mtExams, 'total'))
                : ($grade ? (float)$grade->mt_exam : null);
            $ftExamPct = count($ftExams)
                ? GradeCalculator::avgPercentage(array_column($ftExams, 'score'), array_column($ftExams, 'total'))
                : ($grade ? (float)$grade->ft_exam : null);

            $mtQuizPct = count($mtQuizzes)
                ? GradeCalculator::avgPercentage(array_column($mtQuizzes, 'score'), array_column($mtQuizzes, 'total'))
                : null;
            $ftQuizPct = count($ftQuizzes)
                ? GradeCalculator::avgPercentage(array_column($ftQuizzes, 'score'), array_column($ftQuizzes, 'total'))
                : null;

            return [
                'student' => $student,
                'grade' => $grade,
                'locked' => $locked,
                'pending_edit' => $grade && in_array($grade->id, $pendingEditGradeIds, true),
                'mt_exam_pct' => $mtExamPct,
                'ft_exam_pct' => $ftExamPct,
                'mt_exams' => $mtExams,
                'ft_exams' => $ftExams,
                'mt_quiz_pct' => $mtQuizPct,
                'ft_quiz_pct' => $ftQuizPct,
                'mt_quizzes' => $mtQuizzes,
                'ft_quizzes' => $ftQuizzes,
                'mt_assigns' => $mtAssigns,
                'ft_assigns' => $ftAssigns,
            ];
        });

        $focusStudentId = $request->filled('student_id') ? (int)$request->query('student_id') : null;
        $reopenedOnly = $request->boolean('reopened_only');

        $components = $selectedCourse
            ? GradeComponent::forAssignment($selectedCourse->id)
            : GradeComponent::DEFAULTS;

        if ($focusStudentId !== null) {
            $sheetRows = $sheetRows->filter(fn ($r) => (int)$r['student']->id === $focusStudentId)->values();
        } elseif ($reopenedOnly) {
            $sheetRows = $sheetRows->filter(fn ($r) => !$r['locked'])->values();
        }
        $focusStudent = $focusStudentId !== null ? ($sheetRows->first()['student'] ?? null) : null;

        return view('faculty.grade_entry', [
            'courses' => $activeCourses,
            'allMyCourses' => $allMyCourses,
            'selectedCourse' => $selectedCourse,
            'isArchived' => $isArchived,
            'students' => $enrolledStudents,
            'availableStudents' => $availableStudents,
            'sheetRows' => $sheetRows,
            'components' => $components,
            'focusStudent' => $focusStudent,
            'reopenedOnly' => $reopenedOnly,
        ]);
    }

    public function saveComponents(Request $request): RedirectResponse
    {
        $me = (int)Auth::id();
        $course = CourseAssignment::with('period')
            ->where('id', (int)$request->input('assignment_id', 0))
            ->where('faculty_id', $me)
            ->first();

        if (!$course) {
            return back()->with('err', 'Please select one of your assigned courses first.');
        }

        if (!($course->period?->is_current ?? false)) {
            return back()->with('err', 'Cannot change grading weights on an archived semester.');
        }

        if ($request->boolean('reset_defaults')) {
            GradeComponent::where('assignment_id', $course->id)->delete();
            $cfg = GradeComponent::DEFAULTS;
            $this->recalculateUnlockedGrades($course, $me, $cfg);
            AuditLog::record('components.reset', "assignment #{$course->id}");
            return redirect()->route('faculty.grade_entry', ['assignment_id' => $course->id])
                ->with('ok', 'Grading headers and weights reset to defaults.');
        }

        $parsed = $this->parseAndValidateComponents((array)$request->input('components', []));
        if (isset($parsed['error'])) {
            return back()->with('err', $parsed['error']);
        }
        $cfg = $parsed['config'];

        DB::transaction(function () use ($course, $me, $cfg) {
            GradeComponent::where('assignment_id', $course->id)->delete();
            foreach ($cfg as $key => $item) {
                GradeComponent::create([
                    'assignment_id' => $course->id,
                    'name' => substr("{$key}|{$item['label']}", 0, 60),
                    'weight' => $item['weight'],
                ]);
            }
            $this->recalculateUnlockedGrades($course, $me, $cfg);
        });

        AuditLog::record('components.update', "assignment #{$course->id}");
        return redirect()->route('faculty.grade_entry', ['assignment_id' => $course->id])
            ->with('ok', 'Grading headers & weights saved and draft grades recalculated.');
    }

    public function saveSheet(Request $request): RedirectResponse
    {
        $me = (int)Auth::id();
        $assignmentId = (int)$request->input('assignment_id', 0);

        $course = CourseAssignment::with('period')
            ->where('id', $assignmentId)
            ->where('faculty_id', $me)
            ->first();

        if (!$course) {
            return back()->with('err', 'Please select one of your assigned courses first.');
        }

        $isArchived = !($course->period?->is_current ?? false);
        $enrolledIds = CourseEnrollment::where('assignment_id', $course->id)->pluck('student_id')->all();

        $rows = (array)$request->input('rows', []);
        $singleStudentId = $request->filled('single_student_id') ? (int)$request->input('single_student_id') : null;
        $rowMode = (string)$request->input('row_mode', 'draft');

        $cfg = GradeComponent::forAssignment($course->id);
        if (!$isArchived && $request->has('components')) {
            $parsed = $this->parseAndValidateComponents((array)$request->input('components', []));
            if (isset($parsed['error'])) {
                return back()->with('err', $parsed['error']);
            }
            $cfg = $parsed['config'];
        }

        if ($singleStudentId !== null) {
            $rows = isset($rows[$singleStudentId]) ? [$singleStudentId => $rows[$singleStudentId]] : [];
        }

        $savedCount = 0;
        $submittedCount = 0;
        $skippedLocked = 0;

        DB::transaction(function () use ($rows, $course, $me, $isArchived, $enrolledIds, $singleStudentId, $rowMode, $cfg, $request, &$savedCount, &$submittedCount, &$skippedLocked) {
            if (!$isArchived && $request->has('components')) {
                GradeComponent::where('assignment_id', $course->id)->delete();
                foreach ($cfg as $key => $item) {
                    GradeComponent::create([
                        'assignment_id' => $course->id,
                        'name' => substr("{$key}|{$item['label']}", 0, 60),
                        'weight' => $item['weight'],
                    ]);
                }
            }

            foreach ($rows as $studentId => $row) {
                $studentId = (int)$studentId;
                if (!in_array($studentId, $enrolledIds, true)) {
                    continue;
                }

                $existing = Grade::where('student_id', $studentId)
                    ->where('subject_code', $course->subject_code)
                    ->where('period_id', $course->period_id)
                    ->lockForUpdate()
                    ->first();

                $canEdit = $isArchived
                    ? ($existing !== null && in_array($existing->status, ['draft', 'rejected'], true) && (bool)$existing->is_reopened)
                    : ($existing === null || in_array($existing->status, ['draft', 'rejected'], true));

                if (!$canEdit) {
                    $skippedLocked++;
                    continue;
                }

                $hasInput = $singleStudentId !== null || $existing !== null || $this->rowHasAnyScore($row);
                if (!$hasInput) {
                    continue;
                }

                $terms = [];
                foreach (['mt', 'ft'] as $t) {
                    $exams = json_decode((string)($row["{$t}_exams"] ?? '[]'), true);
                    if (!is_array($exams)) {
                        $exams = [];
                    }
                    $quizzes = json_decode((string)($row["{$t}_quizzes"] ?? '[]'), true);
                    if (!is_array($quizzes)) {
                        $quizzes = [];
                    }
                    $assigns = json_decode((string)($row["{$t}_assigns"] ?? '[]'), true);
                    if (!is_array($assigns)) {
                        $assigns = [];
                    }

                    $examItems = $this->normalizeScoredItems($exams, $row["{$t}_exam"] ?? null, strtoupper($t), 'Exam');
                    $quizItems = $this->normalizeScoredItems($quizzes, $row["{$t}_quiz_pct"] ?? null, strtoupper($t), 'Quiz');
                    $assignItems = $this->normalizeAssignItems($assigns, $row["{$t}_assign_att"] ?? null, strtoupper($t));

                    $exam = GradeCalculator::avgPercentage(
                        array_column($examItems, 'score'),
                        array_column($examItems, 'total')
                    );
                    $lab = GradeCalculator::clamp100($row["{$t}_lab_project"] ?? 0);
                    $quizPct = GradeCalculator::avgPercentage(
                        array_column($quizItems, 'score'),
                        array_column($quizItems, 'total')
                    );
                    $assignPct = GradeCalculator::avgPercentage(array_column($assignItems, 'score'));

                    $terms[$t] = [
                        'exam' => round($exam, 2),
                        'lab' => round($lab, 2),
                        'quiz_pct' => $quizPct,
                        'assign_pct' => $assignPct,
                        'grade' => GradeCalculator::termGrade(
                            $exam,
                            $quizPct,
                            $lab,
                            $assignPct,
                            $cfg["{$t}_exam"]['weight'],
                            $cfg["{$t}_quiz"]['weight'],
                            $cfg["{$t}_lab"]['weight'],
                            $cfg["{$t}_assign"]['weight']
                        ),
                        'exam_items' => $examItems,
                        'quiz_items' => $quizItems,
                        'assign_items' => $assignItems,
                    ];
                }

                $summary = GradeCalculator::summarize(
                    $terms['mt']['grade'],
                    $terms['ft']['grade'],
                    $cfg['mt_weight']['weight'],
                    $cfg['ft_weight']['weight']
                );
                $nextStatus = ($singleStudentId !== null && $rowMode === 'submit') ? 'submitted' : 'draft';

                $payload = [
                    'student_id' => $studentId,
                    'faculty_id' => $me,
                    'period_id' => $course->period_id,
                    'subject_code' => $course->subject_code,
                    'subject_title' => $course->subject_title,
                    'mt_exam' => $terms['mt']['exam'],
                    'mt_lab_project' => $terms['mt']['lab'],
                    'mt_assign_att' => $terms['mt']['assign_pct'],
                    'mt_grade' => $summary['mt_grade'],
                    'ft_exam' => $terms['ft']['exam'],
                    'ft_lab_project' => $terms['ft']['lab'],
                    'ft_assign_att' => $terms['ft']['assign_pct'],
                    'ft_grade' => $summary['ft_grade'],
                    'final_rating' => $summary['final_rating'],
                    'grade_point' => $summary['grade_point'],
                    'remarks' => $summary['remarks'],
                    'status' => $nextStatus,
                    'is_reopened' => ($nextStatus === 'draft' && $isArchived) ? 1 : 0,
                    'review_note' => null,
                ];

                if ($existing) {
                    $existing->update($payload);
                    $grade = $existing;
                    GradeExam::where('grade_id', $grade->id)->delete();
                    GradeQuiz::where('grade_id', $grade->id)->delete();
                    GradeAssignment::where('grade_id', $grade->id)->delete();
                } else {
                    $grade = Grade::create($payload);
                }

                foreach (['mt', 'ft'] as $t) {
                    $TT = strtoupper($t);
                    foreach ($terms[$t]['exam_items'] as $eItem) {
                        GradeExam::create([
                            'grade_id' => $grade->id,
                            'term' => $TT,
                            'exam_name' => $eItem['name'],
                            'score' => $eItem['score'],
                            'total' => $eItem['total'],
                        ]);
                    }
                    foreach ($terms[$t]['quiz_items'] as $qItem) {
                        GradeQuiz::create([
                            'grade_id' => $grade->id,
                            'term' => $TT,
                            'quiz_name' => $qItem['name'],
                            'score' => $qItem['score'],
                            'total' => $qItem['total'],
                        ]);
                    }
                    foreach ($terms[$t]['assign_items'] as $aItem) {
                        GradeAssignment::create([
                            'grade_id' => $grade->id,
                            'term' => $TT,
                            'item_name' => $aItem['name'],
                            'score' => $aItem['score'],
                        ]);
                    }
                }

                $savedCount++;
                if ($nextStatus === 'submitted') {
                    $submittedCount++;
                    AuditLog::record('grade.submit', "grade #{$grade->id}");
                } else {
                    AuditLog::record('grade.save', "grade #{$grade->id}");
                }
            }
        });

        $redirectParams = ['assignment_id' => $course->id];
        if ($request->filled('focus_student_id')) {
            $redirectParams['student_id'] = (int)$request->input('focus_student_id');
        } elseif ($request->boolean('reopened_only')) {
            $redirectParams['reopened_only'] = 1;
        }

        if ($singleStudentId !== null && $skippedLocked > 0 && $savedCount === 0) {
            return redirect()->route('faculty.grade_entry', $redirectParams)
                ->with('err', 'This grade sheet is locked or archived. Request permission from the Dean or Admin to edit it.');
        }

        if ($savedCount === 0) {
            return redirect()->route('faculty.grade_entry', $redirectParams)
                ->with('err', 'No open rows had scores to save.');
        }

        $msg = $submittedCount > 0
            ? 'Grade saved and submitted to the Dean for approval.'
            : "Saved {$savedCount} grade row(s) in the Excel grading sheet.";

        return redirect()->route('faculty.grade_entry', $redirectParams)
            ->with('ok', $msg);
    }

    public function deleteGrade(Request $request, Grade $grade): RedirectResponse
    {
        $me = (int)Auth::id();
        $grade->load('period');

        if ((int)$grade->faculty_id !== $me || !$grade->isEditableByFaculty()) {
            return back()->with('err', 'Only open draft or rejected grade sheets in an active period can be deleted.');
        }

        $id = $grade->id;
        $grade->delete();
        AuditLog::record('grade.delete', "grade #$id");

        return redirect()->route('faculty.grade_entry', ['assignment_id' => $request->input('assignment_id')])
            ->with('ok', 'Grade record deleted.');
    }

    public function saveStudent(Request $request): RedirectResponse
    {
        $sid = trim((string)$request->input('student_id', ''));
        $fn = trim((string)$request->input('first_name', ''));
        $ln = trim((string)$request->input('last_name', ''));
        $co = trim((string)$request->input('course', ''));
        $yl = (string)$request->input('year_level', '1st Year');
        $assignmentId = (int)$request->input('assignment_id', 0);

        if ($sid === '' || $fn === '' || $ln === '' || $co === '') {
            return back()->with('err', 'Please fill in all student fields.');
        }

        try {
            if ($request->filled('id')) {
                $student = Student::findOrFail((int)$request->input('id'));
                $student->update([
                    'student_id' => $sid,
                    'first_name' => $fn,
                    'last_name' => $ln,
                    'course' => $co,
                    'year_level' => $yl,
                ]);
                AuditLog::record('student.update', $sid);
                $msg = 'Student updated successfully!';
            } else {
                $student = Student::create([
                    'student_id' => $sid,
                    'first_name' => $fn,
                    'last_name' => $ln,
                    'course' => $co,
                    'year_level' => $yl,
                ]);
                AuditLog::record('student.create', $sid);

                if ($assignmentId > 0) {
                    $course = CourseAssignment::with('period')
                        ->where('id', $assignmentId)
                        ->where('faculty_id', Auth::id())
                        ->first();
                    if ($course && ($course->period?->is_current ?? false)) {
                        CourseEnrollment::firstOrCreate([
                            'assignment_id' => $course->id,
                            'student_id' => $student->id,
                        ]);
                    }
                }
                $msg = 'Student enrolled successfully!';
            }

            return redirect()->route('faculty.grade_entry', ['assignment_id' => $assignmentId])->with('ok', $msg);
        } catch (QueryException $e) {
            return back()->with('err', 'That Student ID already exists.');
        }
    }

    public function enrollExisting(Request $request): RedirectResponse
    {
        $me = (int)Auth::id();
        $course = CourseAssignment::with('period')
            ->where('id', (int)$request->input('assignment_id', 0))
            ->where('faculty_id', $me)
            ->first();

        if (!$course || !($course->period?->is_current ?? false)) {
            return back()->with('err', 'You can only enroll students into an active semester subject.');
        }

        $student = Student::find((int)$request->input('student_id', 0));
        if (!$student) {
            return back()->with('err', 'Choose a valid student to enroll.');
        }

        CourseEnrollment::firstOrCreate([
            'assignment_id' => $course->id,
            'student_id' => $student->id,
        ]);

        AuditLog::record('enrollment.add', "{$student->student_id} -> {$course->subject_code}");
        return redirect()->route('faculty.grade_entry', ['assignment_id' => $course->id])
            ->with('ok', "Enrolled {$student->last_name}, {$student->first_name} into {$course->subject_code}.");
    }

    public function unenrollStudent(Request $request, Student $student): RedirectResponse
    {
        $me = (int)Auth::id();
        $course = CourseAssignment::with('period')
            ->where('id', (int)$request->input('assignment_id', 0))
            ->where('faculty_id', $me)
            ->first();

        if (!$course || !($course->period?->is_current ?? false)) {
            return back()->with('err', 'Cannot modify enrollment in an archived semester.');
        }

        $hasGrade = Grade::where('student_id', $student->id)
            ->where('subject_code', $course->subject_code)
            ->where('period_id', $course->period_id)
            ->exists();

        if ($hasGrade) {
            return back()->with('err', 'This student already has a grade record in this subject and cannot be removed.');
        }

        CourseEnrollment::where('assignment_id', $course->id)
            ->where('student_id', $student->id)
            ->delete();

        AuditLog::record('enrollment.remove', "{$student->student_id} from {$course->subject_code}");
        return redirect()->route('faculty.grade_entry', ['assignment_id' => $course->id])
            ->with('ok', 'Student removed from this subject.');
    }

    public function exportExcel(Request $request): Response|RedirectResponse
    {
        $me = (int)Auth::id();
        $course = CourseAssignment::with(['period', 'faculty'])
            ->where('id', (int)$request->query('assignment_id', 0))
            ->where('faculty_id', $me)
            ->first();

        if (!$course) {
            return back()->with('err', 'Select an assigned course to export.');
        }

        $export = ExcelWorkbookExporter::build($course, Auth::user()->full_name);

        return response($export['xml'], 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $export['filename'] . '"',
        ]);
    }

    private function rowHasAnyScore(array $row): bool
    {
        foreach (['mt_exam', 'mt_quiz_pct', 'mt_lab_project', 'mt_assign_att', 'ft_exam', 'ft_quiz_pct', 'ft_lab_project', 'ft_assign_att'] as $k) {
            if (isset($row[$k]) && trim((string)$row[$k]) !== '') {
                return true;
            }
        }
        foreach (['mt_exams', 'ft_exams', 'mt_quizzes', 'ft_quizzes', 'mt_assigns', 'ft_assigns'] as $k) {
            $decoded = json_decode((string)($row[$k] ?? '[]'), true);
            if (is_array($decoded) && count($decoded) > 0) {
                return true;
            }
        }
        return false;
    }

    private function normalizeScoredItems(array $items, mixed $fallbackPct, string $term, string $label): array
    {
        $clean = [];
        foreach ($items as $i => $item) {
            $total = max(1.0, (float)($item['total'] ?? 100));
            $score = min($total, max(0.0, (float)($item['score'] ?? 0)));
            $name = trim((string)($item['name'] ?? '')) ?: "{$term} {$label} " . ($i + 1);
            $clean[] = ['name' => $name, 'score' => round($score, 2), 'total' => round($total, 2)];
        }

        if (empty($clean) && $fallbackPct !== null && trim((string)$fallbackPct) !== '') {
            $clean[] = [
                'name' => "{$term} {$label}",
                'score' => round(GradeCalculator::clamp100($fallbackPct), 2),
                'total' => 100.00,
            ];
        }

        return $clean;
    }

    private function normalizeAssignItems(array $items, mixed $fallbackPct, string $term): array
    {
        $clean = [];
        foreach ($items as $i => $item) {
            $score = GradeCalculator::clamp100($item['score'] ?? 0);
            $name = trim((string)($item['name'] ?? '')) ?: "{$term} Assign " . ($i + 1);
            $clean[] = ['name' => $name, 'score' => round($score, 2)];
        }

        if (empty($clean) && $fallbackPct !== null && trim((string)$fallbackPct) !== '') {
            $clean[] = [
                'name' => "{$term} Assign / Att",
                'score' => round(GradeCalculator::clamp100($fallbackPct), 2),
            ];
        }

        return $clean;
    }

    private function parseAndValidateComponents(array $input): array
    {
        $cfg = GradeComponent::DEFAULTS;
        foreach ($cfg as $key => $def) {
            $raw = $input[$key] ?? [];
            $label = trim((string)($raw['label'] ?? $def['label']));
            if ($label === '') {
                $label = $def['label'];
            }
            $weight = round(GradeCalculator::clamp100($raw['weight'] ?? $def['weight']), 2);
            $cfg[$key] = [
                'label' => substr($label, 0, 40),
                'weight' => $weight,
            ];
        }

        $termSum = round($cfg['mt_weight']['weight'] + $cfg['ft_weight']['weight'], 2);
        $mtSum = round($cfg['mt_exam']['weight'] + $cfg['mt_quiz']['weight'] + $cfg['mt_lab']['weight'] + $cfg['mt_assign']['weight'], 2);
        $ftSum = round($cfg['ft_exam']['weight'] + $cfg['ft_quiz']['weight'] + $cfg['ft_lab']['weight'] + $cfg['ft_assign']['weight'], 2);

        if (abs($termSum - 100.0) > 0.05) {
            return ['error' => "Midterm ({$cfg['mt_weight']['weight']}%) + Final Term ({$cfg['ft_weight']['weight']}%) must equal 100% (currently {$termSum}%)."];
        }
        if (abs($mtSum - 100.0) > 0.05) {
            return ['error' => "Midterm component weights must equal 100% (currently {$mtSum}%)."];
        }
        if (abs($ftSum - 100.0) > 0.05) {
            return ['error' => "Final Term component weights must equal 100% (currently {$ftSum}%)."];
        }

        return ['config' => $cfg];
    }

    private function recalculateUnlockedGrades(CourseAssignment $course, int $facultyId, array $cfg): void
    {
        $grades = Grade::with('quizzes')
            ->where('faculty_id', $facultyId)
            ->where('subject_code', $course->subject_code)
            ->where('period_id', $course->period_id)
            ->whereIn('status', ['draft', 'rejected'])
            ->get();

        foreach ($grades as $g) {
            $mtQuiz = GradeCalculator::avgPercentage(
                $g->quizzes->where('term', 'MT')->pluck('score')->all(),
                $g->quizzes->where('term', 'MT')->pluck('total')->all()
            );
            $ftQuiz = GradeCalculator::avgPercentage(
                $g->quizzes->where('term', 'FT')->pluck('score')->all(),
                $g->quizzes->where('term', 'FT')->pluck('total')->all()
            );

            $mtGrade = GradeCalculator::termGrade(
                (float)$g->mt_exam,
                $mtQuiz,
                (float)$g->mt_lab_project,
                (float)$g->mt_assign_att,
                $cfg['mt_exam']['weight'],
                $cfg['mt_quiz']['weight'],
                $cfg['mt_lab']['weight'],
                $cfg['mt_assign']['weight']
            );
            $ftGrade = GradeCalculator::termGrade(
                (float)$g->ft_exam,
                $ftQuiz,
                (float)$g->ft_lab_project,
                (float)$g->ft_assign_att,
                $cfg['ft_exam']['weight'],
                $cfg['ft_quiz']['weight'],
                $cfg['ft_lab']['weight'],
                $cfg['ft_assign']['weight']
            );
            $summary = GradeCalculator::summarize($mtGrade, $ftGrade, $cfg['mt_weight']['weight'], $cfg['ft_weight']['weight']);

            $g->update([
                'mt_grade' => $summary['mt_grade'],
                'ft_grade' => $summary['ft_grade'],
                'final_rating' => $summary['final_rating'],
                'grade_point' => $summary['grade_point'],
                'remarks' => $summary['remarks'],
            ]);
        }
    }
}
