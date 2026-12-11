@extends('layouts.app')

@section('title', 'My Grades')

@section('content')
@php
    $calcGpa = fn ($list) => $list->count()
        ? number_format($list->avg(fn ($g) => (float)$g->grade_point), 2)
        : '-';
@endphp

<div class="vstack gap-4">
    {{-- Student Header Card --}}
    <div class="card card-crimson p-4 d-flex flex-row flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1 class="h4 fw-bold text-crimson mb-1">
                {{ $student ? "{$student->first_name} {$student->last_name}" : auth()->user()->full_name }}
            </h1>
            <p class="text-muted small mb-0">
                {{ $student?->student_id ?? '' }} &middot; {{ $student?->course ?? '' }} &middot; {{ $student?->year_level ?? '' }}
            </p>
            <div class="no-print mt-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                    <i class="bi bi-key-fill me-1"></i>Change Password
                </button>
            </div>
        </div>
        <div class="text-end">
            <div class="text-uppercase text-muted" style="font-size:0.72rem;">Cumulative GPA (Simple Average)</div>
            <div class="h3 fw-bold text-crimson mb-1">{{ $calcGpa($rows) }}</div>
            <button onclick="window.print()" class="no-print btn btn-sm btn-outline-crimson">
                <i class="bi bi-printer-fill me-1"></i>Print unofficial transcript
            </button>
        </div>
    </div>

    {{-- Feature 2: Enrolled Subjects & Live Status (Active Semester) --}}
    <div class="no-print card card-crimson overflow-hidden">
        <div class="card-header card-header-crimson d-flex flex-wrap justify-content-between align-items-center py-3 px-4">
            <span>
                <i class="bi bi-journal-check me-2"></i>My Enrolled Subjects (Active Semester)
            </span>
            @if ($currentPeriod)
                <span class="badge bg-crimson-subtle">{{ $currentPeriod->school_year }} &ndash; {{ $currentPeriod->semester }} Sem</span>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light text-uppercase text-secondary" style="font-size:0.72rem;">
                    <tr>
                        <th class="px-4 py-2">Subject</th>
                        <th class="px-3 py-2">Instructor</th>
                        <th class="px-4 py-2 text-end">Grade Status</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($enrolledCourses as $ec)
                    @php
                        $c = $ec['course'];
                        $badgeCls = match ($ec['status_key']) {
                            'approved'  => 'bg-success-subtle text-success',
                            'submitted' => 'bg-warning text-dark',
                            'rejected'  => 'bg-danger-subtle text-danger',
                            'draft'     => 'bg-info-subtle text-info-emphasis',
                            default     => 'bg-light text-secondary border',
                        };
                    @endphp
                    <tr>
                        <td class="px-4 py-2">
                            <strong class="text-crimson">{{ $c->subject_code }}</strong>
                            <span class="text-muted ms-1">{{ $c->subject_title }}</span>
                        </td>
                        <td class="px-3 py-2">{{ $c->faculty?->full_name ?? '-' }}</td>
                        <td class="px-4 py-2 text-end">
                            <span class="badge {{ $badgeCls }}">{{ $ec['status_label'] }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-4 py-3 text-muted">
                            No subjects enrolled for the active semester yet.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Approved Grades by Semester + Breakdown Modal Trigger --}}
    @forelse ($byPeriod as $period => $list)
        <div class="card card-crimson overflow-hidden">
            <div class="card-header card-header-crimson d-flex justify-content-between align-items-center py-3 px-4">
                <span>{{ $period }}</span>
                <span class="small">Semester GPA: <strong>{{ $calcGpa($list) }}</strong></span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-uppercase text-secondary" style="font-size:0.74rem;">
                        <tr>
                            <th class="px-4 py-2">Subject</th>
                            <th class="px-3 py-2 text-center">Midterm</th>
                            <th class="px-3 py-2 text-center">Final Term</th>
                            <th class="px-3 py-2 text-center">Rating</th>
                            <th class="px-3 py-2 text-center">GP</th>
                            <th class="px-3 py-2 text-center">Remarks</th>
                            <th class="px-4 py-2 text-end no-print">Breakdown</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($list as $g)
                        <tr>
                            <td class="px-4 py-2"><strong>{{ $g->subject_code }}</strong> <span class="text-muted">{{ $g->subject_title }}</span></td>
                            <td class="px-3 py-2 text-center">{{ number_format((float)$g->mt_grade, 2) }}</td>
                            <td class="px-3 py-2 text-center">{{ number_format((float)$g->ft_grade, 2) }}</td>
                            <td class="px-3 py-2 text-center fw-bold">{{ number_format((float)$g->final_rating, 2) }}%</td>
                            <td class="px-3 py-2 text-center fw-semibold">{{ number_format((float)$g->grade_point, 2) }}</td>
                            <td class="px-3 py-2 text-center">
                                <span class="badge {{ $g->remarks === 'Passed' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ $g->remarks }}</span>
                            </td>
                            <td class="px-4 py-2 text-end no-print">
                                <button type="button" class="btn btn-sm btn-outline-crimson py-0 px-2"
                                        onclick="openBreakdown({{ $g->id }})">
                                    <i class="bi bi-list-columns-reverse me-1"></i>View Details
                                </button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="card card-crimson p-4 text-muted small">
            No approved grades yet. Grades appear here after the Dean approves them.
        </div>
    @endforelse

    {{-- Complaints & Inquiries --}}
    @if ($rows->isNotEmpty())
        <div class="no-print row g-4">
            <div class="col-lg-6">
                <div class="card card-crimson p-4 h-100">
                    <h2 class="h6 fw-bold text-crimson mb-1">Grade Inquiry / Correction Request</h2>
                    <p class="small text-muted mb-3">Complaints and correction requests are routed to the <strong>Administrator, Dean, and your Subject Teacher</strong>.</p>
                    <form method="POST" action="{{ route('student.requests.store') }}" class="vstack gap-3">
                        @csrf
                        <select name="grade_id" required class="form-select">
                            @foreach ($rows as $g)
                                <option value="{{ $g->id }}">{{ $g->subject_code }} - {{ number_format((float)$g->final_rating, 2) }}%</option>
                            @endforeach
                        </select>
                        <select name="type" class="form-select">
                            <option value="inquiry">Inquiry (I have a question)</option>
                            <option value="correction">Correction (I believe there is an error)</option>
                        </select>
                        <textarea name="message" rows="3" required placeholder="Explain your concern" class="form-control"></textarea>
                        <button class="btn btn-crimson w-100">Send request</button>
                    </form>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card card-crimson p-4 h-100">
                    <h2 class="h6 fw-bold text-crimson mb-3">My Requests</h2>
                    <ul class="list-group list-group-flush small">
                        @forelse ($requests as $r)
                            <li class="list-group-item px-0 py-2">
                                <strong>{{ $r->grade?->subject_code }}</strong> &middot; {{ $r->type }} &middot;
                                <span class="fw-semibold text-crimson">{{ ucfirst($r->status) }}</span>
                                @if ($r->response)
                                    <div class="text-muted mt-1">Response: {{ $r->response }}</div>
                                @endif
                            </li>
                        @empty
                            <li class="list-group-item px-0 py-2 text-muted">No requests yet.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    @endif
</div>

{{-- Feature 1: Per-Subject Grade Breakdown Modal --}}
<div class="modal fade" id="breakdownModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header text-white" style="background:#991b1b;">
                <div>
                    <h5 class="modal-title fw-semibold mb-0" id="bdSubject">Grade Computation</h5>
                    <div class="small text-white-50" id="bdMeta"></div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body vstack gap-3" id="bdBody"></div>
            <div class="modal-footer justify-content-between">
                <span class="small fw-semibold text-crimson" id="bdSummary"></span>
                <button type="button" class="btn btn-crimson btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- Feature 5: Self-Service Change Password Modal --}}
<div class="modal fade" id="changePasswordModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="{{ route('password.change') }}">
                @csrf
                <div class="modal-header text-white" style="background:#991b1b;">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-key-fill me-2"></i>Change Password</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body vstack gap-3">
                    <div>
                        <label class="form-label small fw-semibold text-uppercase">Current Password</label>
                        <input type="password" name="current_password" required class="form-control">
                    </div>
                    <div>
                        <label class="form-label small fw-semibold text-uppercase">New Password (min 8 characters)</label>
                        <input type="password" name="new_password" required minlength="8" class="form-control">
                    </div>
                    <div>
                        <label class="form-label small fw-semibold text-uppercase">Confirm New Password</label>
                        <input type="password" name="new_password_confirmation" required minlength="8" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-crimson">Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const BREAKDOWNS = @json($breakdowns);
const bdModal = new bootstrap.Modal(document.getElementById('breakdownModal'));

function esc(str) {
    return String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

function renderTermBlock(title, termWeight, termData, cfg, prefix) {
    const examsHtml = (termData.exams || []).length
        ? termData.exams.map(e => `<tr><td>${esc(e.name)}</td><td class="text-end">${Number(e.score).toFixed(2)} / ${Number(e.total).toFixed(2)}</td></tr>`).join('')
        : `<tr><td>${esc(cfg[prefix + '_exam'].label)}</td><td class="text-end">${Number(termData.exam).toFixed(2)}%</td></tr>`;

    const quizzesHtml = termData.quizzes.length
        ? termData.quizzes.map(q => `<tr><td>${esc(q.name)}</td><td class="text-end">${Number(q.score).toFixed(2)} / ${Number(q.total).toFixed(2)}</td></tr>`).join('')
        : '<tr><td colspan="2" class="text-muted">No itemized quizzes recorded</td></tr>';

    const assignsHtml = termData.assigns.length
        ? termData.assigns.map(a => `<tr><td>${esc(a.name)}</td><td class="text-end">${Number(a.score).toFixed(2)}%</td></tr>`).join('')
        : '<tr><td colspan="2" class="text-muted">No itemized assignments recorded</td></tr>';

    return `
        <div class="border rounded-3 p-3 bg-light">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong class="text-crimson">${esc(title)} (${Number(termWeight).toFixed(2)}% of Final)</strong>
                <span class="badge bg-crimson-subtle">Term Grade: ${Number(termData.grade).toFixed(2)}%</span>
            </div>
            <div class="row g-2 small mb-2">
                <div class="col-6 col-md-3"><div class="p-2 bg-white border rounded text-center">
                    <div class="text-muted">${esc(cfg[prefix + '_exam'].label)} (${cfg[prefix + '_exam'].weight}%)</div>
                    <div class="fw-bold">${Number(termData.exam).toFixed(2)}%</div>
                </div></div>
                <div class="col-6 col-md-3"><div class="p-2 bg-white border rounded text-center">
                    <div class="text-muted">${esc(cfg[prefix + '_quiz'].label)} (${cfg[prefix + '_quiz'].weight}%)</div>
                    <div class="fw-bold">${Number(termData.quiz_avg).toFixed(2)}%</div>
                </div></div>
                <div class="col-6 col-md-3"><div class="p-2 bg-white border rounded text-center">
                    <div class="text-muted">${esc(cfg[prefix + '_lab'].label)} (${cfg[prefix + '_lab'].weight}%)</div>
                    <div class="fw-bold">${Number(termData.lab).toFixed(2)}%</div>
                </div></div>
                <div class="col-6 col-md-3"><div class="p-2 bg-white border rounded text-center">
                    <div class="text-muted">${esc(cfg[prefix + '_assign'].label)} (${cfg[prefix + '_assign'].weight}%)</div>
                    <div class="fw-bold">${Number(termData.assign_avg).toFixed(2)}%</div>
                </div></div>
            </div>
            <div class="row g-2 small">
                <div class="col-md-4">
                    <table class="table table-sm table-bordered bg-white mb-0">
                        <thead class="table-light"><tr><th colspan="2">Exams</th></tr></thead>
                        <tbody>${examsHtml}</tbody>
                    </table>
                </div>
                <div class="col-md-4">
                    <table class="table table-sm table-bordered bg-white mb-0">
                        <thead class="table-light"><tr><th colspan="2">Quizzes</th></tr></thead>
                        <tbody>${quizzesHtml}</tbody>
                    </table>
                </div>
                <div class="col-md-4">
                    <table class="table table-sm table-bordered bg-white mb-0">
                        <thead class="table-light"><tr><th colspan="2">Assignments / Att</th></tr></thead>
                        <tbody>${assignsHtml}</tbody>
                    </table>
                </div>
            </div>
        </div>
    `;
}

function openBreakdown(gradeId) {
    const d = BREAKDOWNS[gradeId];
    if (!d) return;
    document.getElementById('bdSubject').textContent = d.subject;
    document.getElementById('bdMeta').textContent = `${d.period} · Instructor: ${d.instructor}`;
    document.getElementById('bdBody').innerHTML =
        renderTermBlock(d.components.mt_weight.label, d.components.mt_weight.weight, d.mt, d.components, 'mt') +
        renderTermBlock(d.components.ft_weight.label, d.components.ft_weight.weight, d.ft, d.components, 'ft');
    document.getElementById('bdSummary').textContent =
        `Final Rating: ${Number(d.final_rating).toFixed(2)}% · GP: ${Number(d.grade_point).toFixed(2)} (${d.remarks})`;
    bdModal.show();
}
</script>
@endpush
