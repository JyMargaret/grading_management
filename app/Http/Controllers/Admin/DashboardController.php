<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\AuditLog;
use App\Models\CourseAssignment;
use App\Models\CourseEnrollment;
use App\Models\Grade;
use App\Models\GradeEditRequest;
use App\Models\GradeRequest;
use App\Models\Student;
use App\Models\User;
use App\Services\ArchiveExplorerService;
use App\Services\ExcelWorkbookExporter;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $users = User::orderBy('role')->orderBy('username')->get();
        $facultyList = $users->where('role', 'faculty')->values();
        $periods = AcademicPeriod::orderByDesc('school_year')->orderBy('semester')->get();
        $currentPeriod = $periods->firstWhere('is_current', 1);

        $assignments = CourseAssignment::with(['faculty', 'period'])
            ->withCount('enrollments')
            ->get()
            ->sortByDesc(fn ($ca) => ($ca->period?->is_current ? '1_' : '0_') . ($ca->period?->school_year ?? '') . '_' . ($ca->period?->semester ?? ''))
            ->values();

        $activeAssignments = $assignments->filter(fn ($ca) => (bool)($ca->period?->is_current ?? false))->values();
        $allStudents = Student::orderBy('last_name')->orderBy('first_name')->get();

        $pendingComplaints = GradeRequest::with(['student', 'grade.faculty', 'grade.period'])
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->get();

        $pendingEditRequests = GradeEditRequest::with(['grade.student', 'grade.period', 'faculty'])
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->get();

        $logs = AuditLog::with('user')->orderByDesc('id')->limit(20)->get();
        $dbDriver = DB::connection()->getDriverName();

        return view('admin.index', compact(
            'users',
            'facultyList',
            'periods',
            'currentPeriod',
            'assignments',
            'activeAssignments',
            'allStudents',
            'pendingComplaints',
            'pendingEditRequests',
            'logs',
            'dbDriver'
        ));
    }

    public function archive(Request $request): View
    {
        $explorer = ArchiveExplorerService::build($request, null);
        return view('admin.archive', $explorer);
    }

    public function exportArchiveExcel(Request $request): Response|RedirectResponse
    {
        $course = CourseAssignment::with(['period', 'faculty'])
            ->find((int)$request->query('assignment_id', 0));

        if (!$course) {
            return back()->with('err', 'Archived grading sheet file not found.');
        }

        $export = ExcelWorkbookExporter::build($course, $course->faculty?->full_name ?? 'Instructor');

        return response($export['xml'], 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $export['filename'] . '"',
        ]);
    }

    public function createUser(Request $request): RedirectResponse
    {
        $username = trim((string)$request->input('username', ''));
        $full = trim((string)$request->input('full_name', ''));
        $role = (string)$request->input('role', '');
        $pw = (string)$request->input('password', '');
        $dept = trim((string)$request->input('department', '')) ?: null;
        $sno = trim((string)$request->input('student_no', ''));

        if ($username === '' || $full === '') {
            return back()->with('err', 'Username and full name are required.');
        }
        if (!isset(User::ROLE_LABELS[$role])) {
            return back()->with('err', 'Invalid role.');
        }
        if (strlen($pw) < 8) {
            return back()->with('err', 'Password must be at least 8 characters.');
        }

        $sfk = null;
        if ($role === 'student') {
            $student = Student::where('student_id', $sno)->first();
            if (!$student) {
                return back()->with('err', 'Student No. not found. Enroll the student first.');
            }
            $sfk = $student->id;
        }

        try {
            User::create([
                'username' => $username,
                'password_hash' => Hash::make($pw),
                'full_name' => $full,
                'role' => $role,
                'department' => $dept,
                'student_fk' => $sfk,
            ]);
            AuditLog::record('user.create', "$username ($role)");
            return back()->with('ok', "User '$username' created.");
        } catch (QueryException $e) {
            return back()->with('err', 'That username already exists.');
        }
    }

    public function toggleUser(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('err', 'You cannot deactivate your own account.');
        }

        $user->is_active = $user->is_active ? 0 : 1;
        $user->save();
        AuditLog::record('user.toggle', "user #{$user->id}");

        return back()->with('ok', 'Account status updated.');
    }

    public function changeRole(Request $request, User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('err', 'You cannot change your own role.');
        }
        $role = (string)$request->input('role', '');
        if (!isset(User::ROLE_LABELS[$role])) {
            return back()->with('err', 'Invalid role.');
        }

        $user->role = $role;
        $user->save();
        AuditLog::record('user.role', "user #{$user->id} -> $role");

        return back()->with('ok', 'Role updated.');
    }

    public function addPeriod(Request $request): RedirectResponse
    {
        $sy = trim((string)$request->input('school_year', ''));
        $sem = (string)$request->input('semester', '');

        if (!preg_match('/^\d{4}-\d{4}$/', $sy)) {
            return back()->with('err', 'School year must look like 2025-2026.');
        }
        if (!in_array($sem, ['1st', '2nd', 'Summer'], true)) {
            return back()->with('err', 'Invalid semester.');
        }

        try {
            AcademicPeriod::create(['school_year' => $sy, 'semester' => $sem]);
            AuditLog::record('period.add', "$sy $sem");
            return back()->with('ok', 'Academic period added.');
        } catch (QueryException $e) {
            return back()->with('err', 'That academic period already exists.');
        }
    }

    public function setCurrentPeriod(Request $request, ?AcademicPeriod $period = null): RedirectResponse
    {
        $target = $period ?? AcademicPeriod::find((int)$request->input('period_id', 0));
        if (!$target) {
            return back()->with('err', 'Choose a valid academic period.');
        }

        DB::transaction(function () use ($target) {
            AcademicPeriod::query()->update(['is_current' => 0]);
            $target->is_current = 1;
            $target->save();
        });
        AuditLog::record('period.current', "period #{$target->id} ({$target->school_year} {$target->semester})");

        return back()->with('ok', "Active period changed to {$target->school_year} - {$target->semester} Sem. Previous periods are now archived.");
    }

    public function assignCourse(Request $request): RedirectResponse
    {
        $fid = (int)$request->input('faculty_id', 0);
        $pid = (int)$request->input('period_id', 0);
        $code = strtoupper(trim((string)$request->input('subject_code', '')));
        $title = trim((string)$request->input('subject_title', ''));

        if (!$fid || !$pid || $code === '' || $title === '') {
            return back()->with('err', 'All course assignment fields are required.');
        }
        if (!User::where('id', $fid)->where('role', 'faculty')->exists()) {
            return back()->with('err', 'Choose a valid faculty member.');
        }
        if (!AcademicPeriod::where('id', $pid)->exists()) {
            return back()->with('err', 'Choose a valid academic period.');
        }

        try {
            CourseAssignment::create([
                'faculty_id' => $fid,
                'subject_code' => $code,
                'subject_title' => $title,
                'period_id' => $pid,
            ]);
            AuditLog::record('course.assign', "$code -> faculty #$fid (period #$pid)");
            return back()->with('ok', "Assigned $code ($title).");
        } catch (QueryException $e) {
            return back()->with('err', 'That course assignment already exists.');
        }
    }

    public function deleteAssignment(CourseAssignment $assignment): RedirectResponse
    {
        $assignment->delete();
        AuditLog::record('course.unassign', "assignment #{$assignment->id}");

        return back()->with('ok', 'Course assignment removed.');
    }

    public function enrollStudent(Request $request): RedirectResponse
    {
        $assignmentId = (int)$request->input('assignment_id', 0);
        $studentId = (int)$request->input('student_id', 0);

        $asg = CourseAssignment::find($assignmentId);
        $stu = Student::find($studentId);
        if (!$asg || !$stu) {
            return back()->with('err', 'Choose a valid course assignment and student.');
        }

        try {
            CourseEnrollment::firstOrCreate([
                'assignment_id' => $asg->id,
                'student_id' => $stu->id,
            ]);
            AuditLog::record('enrollment.add', "{$stu->student_id} -> {$asg->subject_code} (period #{$asg->period_id})");
            return back()->with('ok', "Enrolled {$stu->last_name}, {$stu->first_name} in {$asg->subject_code}.");
        } catch (QueryException $e) {
            return back()->with('err', 'Student is already enrolled in that subject.');
        }
    }

    public function resolveComplaint(Request $request, GradeRequest $gradeRequest): RedirectResponse
    {
        $decision = $request->input('decision') === 'approve' ? 'approved' : 'rejected';
        $note = trim((string)$request->input('note', ''));

        if ($gradeRequest->status !== 'pending') {
            return back()->with('err', 'This complaint/request is already resolved.');
        }

        DB::transaction(function () use ($gradeRequest, $decision, $note) {
            $gradeRequest->update([
                'status' => $decision,
                'response' => $note ?: null,
                'resolved_by' => Auth::id(),
                'resolved_at' => now(),
            ]);

            if ($decision === 'approved' && $gradeRequest->type === 'correction') {
                Grade::where('id', $gradeRequest->grade_id)->update([
                    'status' => 'draft',
                    'is_reopened' => 1,
                    'review_note' => $note ? "Re-opened by Admin: $note" : 'Re-opened by Admin from student complaint.',
                ]);
            }
        });

        AuditLog::record("request.$decision", "request #{$gradeRequest->id} (admin)");
        return back()->with('ok', $decision === 'approved' && $gradeRequest->type === 'correction'
            ? 'Correction approved and grade unlocked for the teacher to edit.'
            : "Student complaint marked as $decision.");
    }

    public function resolveEditRequest(Request $request, GradeEditRequest $editRequest): RedirectResponse
    {
        $decision = $request->input('decision') === 'approve' ? 'approved' : 'rejected';
        $note = trim((string)$request->input('note', ''));

        if ($editRequest->status !== 'pending') {
            return back()->with('err', 'This edit request has already been reviewed.');
        }

        DB::transaction(function () use ($editRequest, $decision, $note) {
            $editRequest->update([
                'status' => $decision,
                'reviewed_by' => Auth::id(),
                'review_note' => $note ?: null,
                'reviewed_at' => now(),
            ]);

            if ($decision === 'approved') {
                Grade::where('id', $editRequest->grade_id)->update([
                    'status' => 'draft',
                    'is_reopened' => 1,
                    'review_note' => $note ? "Edit approved by Admin: $note" : 'Re-opened for editing by Admin.',
                ]);
            }
        });

        AuditLog::record("grade_edit.$decision", "edit_request #{$editRequest->id} (admin)");
        return back()->with('ok', $decision === 'approved'
            ? 'Permission granted! The grade sheet is now active for editing by the teacher.'
            : 'Edit permission request rejected.');
    }

    public function reopenGrade(Request $request, Grade $grade): RedirectResponse
    {
        $note = trim((string)$request->input('note', ''));
        $grade->update([
            'status' => 'draft',
            'is_reopened' => 1,
            'review_note' => $note ?: 'Re-opened for editing by Admin.',
        ]);

        AuditLog::record('grade.reopen', "grade #{$grade->id} (admin)");
        return back()->with('ok', "Grade #{$grade->id} is now re-opened for editing by the assigned teacher.");
    }
}
