<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\AuditLog;
use App\Models\CourseAssignment;
use App\Models\Grade;
use App\Models\GradeEditRequest;
use App\Models\GradeRequest;
use App\Services\ArchiveExplorerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $me = (int)Auth::id();
        $currentPeriod = AcademicPeriod::where('is_current', 1)->first();

        $courses = CourseAssignment::with('period')
            ->withCount('enrollments')
            ->where('faculty_id', $me)
            ->whereHas('period', fn ($q) => $q->where('is_current', 1))
            ->orderBy('subject_code')
            ->get();

        $grades = Grade::with(['student', 'period'])
            ->where('faculty_id', $me)
            ->where(function ($q) {
                $q->whereHas('period', fn ($p) => $p->where('is_current', 1))
                    ->orWhere('is_reopened', 1);
            })
            ->orderByDesc('id')
            ->get();

        // Complaints filed by students for subjects handled by this teacher
        $complaints = GradeRequest::with(['student', 'grade.period'])
            ->whereHas('grade', fn ($q) => $q->where('faculty_id', $me))
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        $editRequests = GradeEditRequest::with(['grade.student', 'grade.period', 'reviewer'])
            ->where('faculty_id', $me)
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $pendingEditGradeIds = GradeEditRequest::where('faculty_id', $me)
            ->where('status', 'pending')
            ->pluck('grade_id')
            ->all();

        $archivedCourseCount = CourseAssignment::where('faculty_id', $me)
            ->whereHas('period', fn ($q) => $q->where('is_current', 0))
            ->count();

        $assignmentLookup = CourseAssignment::where('faculty_id', $me)->get()
            ->keyBy(fn ($ca) => "{$ca->subject_code}|{$ca->period_id}");

        return view('faculty.index', compact(
            'currentPeriod',
            'courses',
            'grades',
            'complaints',
            'editRequests',
            'pendingEditGradeIds',
            'archivedCourseCount',
            'assignmentLookup'
        ));
    }

    public function archive(Request $request): View
    {
        $explorer = ArchiveExplorerService::build($request, (int)Auth::id());
        return view('faculty.archive', $explorer);
    }

    public function submitGrade(Grade $grade): RedirectResponse
    {
        $me = (int)Auth::id();
        $grade->load('period');

        if ((int)$grade->faculty_id !== $me || !$grade->isEditableByFaculty()) {
            return back()->with('err', 'Only your open draft, rejected, or re-opened grade sheets can be submitted.');
        }

        $grade->status = 'submitted';
        $grade->save();
        AuditLog::record('grade.submit', "grade #{$grade->id}");

        return back()->with('ok', 'Grade submitted to the Dean for approval.');
    }

    public function requestEdit(Request $request, Grade $grade): RedirectResponse
    {
        $me = (int)Auth::id();
        $grade->load('period');

        if ((int)$grade->faculty_id !== $me) {
            return back()->with('err', 'You can only request edit permission for your own handled subjects.');
        }

        if ($grade->isEditableByFaculty()) {
            return back()->with('err', 'This grade is already open for editing.');
        }

        $reason = trim((string)$request->input('reason', ''));
        if ($reason === '') {
            return back()->with('err', 'Please explain why you need permission to edit this grade.');
        }

        $alreadyPending = GradeEditRequest::where('grade_id', $grade->id)
            ->where('faculty_id', $me)
            ->where('status', 'pending')
            ->exists();

        if ($alreadyPending) {
            return back()->with('err', 'An edit permission request for this grade is already pending Dean/Admin approval.');
        }

        GradeEditRequest::create([
            'grade_id' => $grade->id,
            'faculty_id' => $me,
            'reason' => $reason,
            'status' => 'pending',
        ]);

        AuditLog::record('grade_edit.request', "grade #{$grade->id}");
        return back()->with('ok', 'Edit permission request sent to the Dean and Administrator.');
    }
}
