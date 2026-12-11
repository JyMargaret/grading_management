@extends('layouts.app')

@section('title', 'Faculty Dashboard')

@section('content')
<div class="row g-4">
    <div class="col-12">
        <div class="card card-crimson">
            <div class="card-header card-header-crimson d-flex flex-wrap justify-content-between align-items-center gap-2 py-3 px-4">
                <span>
                    <i class="bi bi-journal-bookmark-fill me-2"></i>My Assigned Courses
                    @if ($currentPeriod)
                        <span class="badge bg-crimson-subtle ms-2">{{ $currentPeriod->school_year }} &ndash; {{ $currentPeriod->semester }} Sem</span>
                    @endif
                </span>
                <div class="d-flex gap-2">
                    <a href="{{ route('faculty.archive') }}" class="btn btn-outline-crimson btn-sm">
                        <i class="bi bi-archive-fill me-1"></i>Archive ({{ $archivedCourseCount }})
                    </a>
                    <a href="{{ route('faculty.grade_entry') }}" class="btn btn-crimson btn-sm">
                        <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i>Open Excel Grading Sheet
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    @forelse ($courses as $c)
                        <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center px-4 py-3">
                            <div>
                                <span class="badge bg-crimson-subtle me-2">{{ $c->subject_code }}</span>
                                <span class="fw-semibold">{{ $c->subject_title }}</span>
                                <span class="text-muted small ms-2">({{ $c->enrollments_count }} enrolled)</span>
                            </div>
                            <a href="{{ route('faculty.grade_entry', ['assignment_id' => $c->id]) }}" class="btn btn-sm btn-outline-crimson">
                                Open Excel Sheet
                            </a>
                        </li>
                    @empty
                        <li class="list-group-item px-4 py-4 text-muted">No courses assigned for the current period. Ask the Administrator.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    {{-- Student Complaints Routed to Subject Teacher --}}
    <div class="col-lg-6">
        <div class="card card-crimson overflow-hidden h-100">
            <div class="card-header card-header-crimson py-3 px-4">
                <i class="bi bi-exclamation-diamond-fill me-2"></i>Student Complaints for My Subjects ({{ $complaints->count() }})
            </div>
            <div class="list-group list-group-flush">
                @forelse ($complaints as $comp)
                    @php
                        $cg = $comp->grade;
                        $asg = $cg ? ($assignmentLookup->get("{$cg->subject_code}|{$cg->period_id}")) : null;
                        $pendingPerm = $cg && in_array($cg->id, $pendingEditGradeIds, true);
                    @endphp
                    <div class="list-group-item p-3 px-4 vstack gap-2 small">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>
                                <strong>{{ $comp->student?->last_name }}, {{ $comp->student?->first_name }}</strong> &middot;
                                <span class="badge bg-crimson-subtle">{{ $cg?->subject_code }}</span>
                                <span class="text-muted">({{ $cg?->period?->school_year }} {{ $cg?->period?->semester }})</span>
                            </span>
                            <span class="badge {{ $comp->status === 'pending' ? 'bg-warning text-dark' : ($comp->status === 'approved' ? 'bg-success' : 'bg-danger') }}">
                                {{ ucfirst($comp->status) }}
                            </span>
                        </div>
                        <div class="p-2 rounded bg-light border text-secondary">{{ $comp->message }}</div>
                        @if ($cg && $cg->isEditableByFaculty() && $asg)
                            <div>
                                <a href="{{ route('faculty.grade_entry', ['assignment_id' => $asg->id, 'student_id' => $cg->student_id]) }}" class="btn btn-sm btn-crimson">
                                    Edit Re-opened Grade
                                </a>
                            </div>
                        @elseif ($cg && $pendingPerm)
                            <span class="text-warning fw-semibold">Edit permission pending Dean / Admin approval</span>
                        @elseif ($cg)
                            <form method="POST" action="{{ route('faculty.grades.request_edit', $cg->id) }}" class="d-flex gap-2">
                                @csrf
                                <input name="reason" required value="Student complaint: {{ \Illuminate\Support\Str::limit($comp->message, 60) }}" class="form-control form-control-sm">
                                <button class="btn btn-sm btn-outline-crimson text-nowrap">Ask Dean/Admin Permission</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="p-4 text-muted small">No student complaints for your subjects.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- My Grade Edit Permission Requests --}}
    <div class="col-lg-6">
        <div class="card card-crimson overflow-hidden h-100">
            <div class="card-header card-header-crimson py-3 px-4">
                <i class="bi bi-unlock-fill me-2"></i>My Edit Permission Requests
            </div>
            <div class="list-group list-group-flush">
                @forelse ($editRequests as $er)
                    @php
                        $eg = $er->grade;
                        $asg = $eg ? ($assignmentLookup->get("{$eg->subject_code}|{$eg->period_id}")) : null;
                    @endphp
                    <div class="list-group-item p-3 px-4 small d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <strong>{{ $eg?->student?->last_name }}, {{ $eg?->student?->first_name }}</strong> &middot;
                            {{ $eg?->subject_code }} ({{ $eg?->period?->school_year }} {{ $eg?->period?->semester }})
                            <div class="text-muted">{{ $er->reason }}</div>
                            @if ($er->review_note)
                                <div class="text-crimson mt-1">Note: {{ $er->review_note }}</div>
                            @endif
                        </div>
                        <div class="text-end">
                            <span class="badge {{ $er->status === 'pending' ? 'bg-warning text-dark' : ($er->status === 'approved' ? 'bg-success' : 'bg-danger') }}">
                                {{ ucfirst($er->status) }}
                            </span>
                            @if ($er->status === 'approved' && $eg?->isEditableByFaculty() && $asg)
                                <div class="mt-1">
                                    <a href="{{ route('faculty.grade_entry', ['assignment_id' => $asg->id, 'student_id' => $eg->student_id]) }}" class="btn btn-sm btn-crimson py-0 px-2">Open Sheet</a>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-4 text-muted small">No edit permission requests yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Current & Re-opened Grade Sheets --}}
    <div class="col-12">
        <div class="card card-crimson overflow-hidden">
            <div class="card-header card-header-crimson py-3 px-4">
                <i class="bi bi-table me-2"></i>Active &amp; Re-opened Grade Sheets
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-uppercase text-secondary" style="font-size:0.74rem;">
                        <tr>
                            <th class="px-4 py-3">Student</th>
                            <th class="px-3 py-3">Subject</th>
                            <th class="px-3 py-3">Period</th>
                            <th class="px-3 py-3 text-center">Final Rating</th>
                            <th class="px-3 py-3 text-center">GP</th>
                            <th class="px-3 py-3 text-center">Remarks</th>
                            <th class="px-3 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($grades as $g)
                        @php
                            $badge = match ($g->status) {
                                'approved'  => 'bg-success',
                                'submitted' => 'bg-warning text-dark',
                                'rejected'  => 'bg-danger',
                                default     => 'bg-secondary',
                            };
                            $asg = $assignmentLookup->get("{$g->subject_code}|{$g->period_id}");
                            $pendingPerm = in_array($g->id, $pendingEditGradeIds, true);
                        @endphp
                        <tr>
                            <td class="px-4 py-3 fw-medium">{{ $g->student?->last_name }}, {{ $g->student?->first_name }}</td>
                            <td class="px-3 py-3">{{ $g->subject_code }}</td>
                            <td class="px-3 py-3 text-muted">
                                {{ $g->period?->school_year }} {{ $g->period?->semester }}
                                @if ($g->is_reopened)
                                    <span class="badge bg-warning text-dark ms-1">Re-opened</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-center fw-bold">{{ number_format((float)$g->final_rating, 2) }}%</td>
                            <td class="px-3 py-3 text-center">{{ number_format((float)$g->grade_point, 2) }}</td>
                            <td class="px-3 py-3 text-center">
                                <span class="badge {{ $g->remarks === 'Passed' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ $g->remarks }}</span>
                            </td>
                            <td class="px-3 py-3 text-center">
                                <span class="badge {{ $badge }}">{{ ucfirst($g->status) }}</span>
                                @if ($g->review_note)
                                    <div class="text-danger small mt-1">{{ $g->review_note }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-end text-nowrap">
                                @if ($g->isEditableByFaculty())
                                    @if ($asg)
                                        <a href="{{ route('faculty.grade_entry', $g->is_reopened ? ['assignment_id' => $asg->id, 'student_id' => $g->student_id] : ['assignment_id' => $asg->id]) }}" class="btn btn-sm btn-outline-crimson me-1">Edit</a>
                                    @endif
                                    <form method="POST" action="{{ route('faculty.grades.submit', $g->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-crimson">Submit to Dean</button>
                                    </form>
                                @elseif ($pendingPerm)
                                    <span class="badge bg-warning text-dark">Pending Permission</span>
                                @else
                                    <button type="button" class="btn btn-sm btn-outline-secondary"
                                            onclick="openPermModal({{ $g->id }}, '{{ e(($g->student?->last_name ?? '') . ', ' . ($g->student?->first_name ?? '') . ' - ' . $g->subject_code) }}')">
                                        <i class="bi bi-unlock me-1"></i>Request Edit
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No active or re-opened grade sheets yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Request Edit Permission Modal --}}
<div class="modal fade" id="permModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" id="permModalForm">
                @csrf
                <div class="modal-header text-white" style="background:#991b1b;">
                    <h5 class="modal-title fw-semibold">Request Permission to Edit Grade</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body vstack gap-3">
                    <div class="small text-muted">
                        This grade is locked or archived. Explain why you need the <strong>Dean or Administrator</strong> to re-open it for editing:
                    </div>
                    <div class="fw-semibold text-crimson" id="permModalTarget"></div>
                    <textarea name="reason" rows="3" required placeholder="e.g., Student appeal / encoding error on Final Exam" class="form-control"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-crimson">Send Request to Dean &amp; Admin</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const permModal = new bootstrap.Modal(document.getElementById('permModal'));
function openPermModal(gradeId, label) {
    document.getElementById('permModalTarget').textContent = label;
    document.getElementById('permModalForm').action = `{{ url('/faculty/grades') }}/${gradeId}/request-edit`;
    permModal.show();
}
</script>
@endpush
