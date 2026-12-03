<?php

namespace App\Http\Controllers\Dean;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Grade;
use App\Models\GradeEditRequest;
use App\Models\GradeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $sheets = Grade::with(['student', 'faculty', 'period'])
            ->where('status', 'submitted')
            ->orderBy('id')
            ->get();

        $requests = GradeRequest::with(['student', 'grade.faculty', 'grade.period'])
            ->where('status', 'pending')
            ->orderBy('id')
            ->get();

        $editRequests = GradeEditRequest::with(['grade.student', 'grade.period', 'faculty'])
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->get();

        $stats = DB::table('grades')
            ->selectRaw("subject_code, COUNT(*) AS n, ROUND(AVG(final_rating), 2) AS avg, SUM(CASE WHEN remarks = 'Passed' THEN 1 ELSE 0 END) AS passed")
            ->where('status', 'approved')
            ->groupBy('subject_code')
            ->orderBy('subject_code')
            ->get();

        return view('dean.index', compact('sheets', 'requests', 'editRequests', 'stats'));
    }

    public function reviewGrade(Request $request, Grade $grade): RedirectResponse
    {
        $decision = $request->input('decision') === 'approve' ? 'approved' : 'rejected';
        $note = trim((string)$request->input('note', ''));

        if ($decision === 'rejected' && $note === '') {
            return back()->with('err', 'Please add a note when rejecting a grade sheet.');
        }

        if ($grade->status !== 'submitted') {
            return back()->with('err', 'This grade sheet is no longer awaiting approval.');
        }

        $grade->update([
            'status' => $decision,
            'is_reopened' => $decision === 'approved' ? 0 : $grade->is_reopened,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'review_note' => $note ?: null,
        ]);

        AuditLog::record("grade.$decision", "grade #{$grade->id}");
        return back()->with('ok', "Grade sheet $decision.");
    }

    public function resolveRequest(Request $request, GradeRequest $gradeRequest): RedirectResponse
    {
        $decision = $request->input('decision') === 'approve' ? 'approved' : 'rejected';
        $note = trim((string)$request->input('note', ''));

        if ($gradeRequest->status !== 'pending') {
            return back()->with('err', 'This request has already been resolved.');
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
                    'review_note' => $note ? "Re-opened by Dean: $note" : 'Re-opened by Dean from student complaint.',
                ]);
            }
        });

        AuditLog::record("request.$decision", "request #{$gradeRequest->id}");
        return back()->with('ok', "Request $decision.");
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
                    'review_note' => $note ? "Edit approved by Dean: $note" : 'Re-opened for editing by Dean.',
                ]);
            }
        });

        AuditLog::record("grade_edit.$decision", "edit_request #{$editRequest->id} (dean)");
        return back()->with('ok', $decision === 'approved'
            ? 'Permission granted! The grade sheet is now active for editing by the teacher.'
            : 'Edit permission request rejected.');
    }
}
