@extends('layouts.app')

@section('title', 'Dean')

@section('content')
<div class="vstack gap-4">
    <div class="card card-crimson overflow-hidden">
        <div class="card-header card-header-crimson py-3 px-4">
            <i class="bi bi-clipboard2-check-fill me-2"></i>Grade Sheets Awaiting Approval ({{ $sheets->count() }})
        </div>
        <div class="list-group list-group-flush">
            @forelse ($sheets as $g)
                <form method="POST" action="{{ route('dean.grades.review', $g->id) }}" class="list-group-item p-3 px-4 d-flex flex-wrap align-items-center gap-3">
                    @csrf
                    <div class="flex-grow-1" style="min-width:220px;">
                        <div class="fw-semibold">{{ $g->student?->last_name }}, {{ $g->student?->first_name }}
                            <span class="text-muted small ms-1">{{ $g->student?->student_id }}</span>
                            @if (!($g->period?->is_current ?? true))
                                <span class="badge bg-warning text-dark ms-1">Archived Period (Re-submitted)</span>
                            @endif
                        </div>
                        <div class="text-muted small">{{ $g->subject_code }} &middot; {{ $g->faculty?->full_name ?? '-' }} &middot; {{ $g->period ? "{$g->period->school_year} {$g->period->semester}" : '-' }}</div>
                    </div>
                    <div class="text-center px-2">
                        <div class="fw-bold text-crimson">{{ number_format((float)$g->final_rating, 2) }}%</div>
                        <div class="text-muted" style="font-size:0.75rem;">GP {{ number_format((float)$g->grade_point, 2) }}</div>
                    </div>
                    <input name="note" placeholder="Note (required to reject)" class="form-control form-control-sm" style="max-width:230px;">
                    <div class="d-flex gap-2">
                        <button name="decision" value="approve" class="btn btn-sm btn-success fw-medium">Approve</button>
                        <button name="decision" value="reject" class="btn btn-sm btn-danger fw-medium">Reject</button>
                    </div>
                </form>
            @empty
                <div class="p-4 text-muted small">Nothing waiting for approval.</div>
            @endforelse
        </div>
    </div>

    <div class="card card-crimson overflow-hidden">
        <div class="card-header card-header-crimson py-3 px-4">
            <i class="bi bi-unlock-fill me-2"></i>Teacher Grade Edit Permission Requests ({{ $editRequests->count() }})
        </div>
        <div class="list-group list-group-flush">
            @forelse ($editRequests as $er)
                <form method="POST" action="{{ route('dean.edit_requests.resolve', $er->id) }}" class="list-group-item p-3 px-4 vstack gap-2">
                    @csrf
                    <div class="small">
                        <strong>{{ $er->faculty?->full_name }}</strong> requests permission to edit
                        <strong>{{ $er->grade?->student?->last_name }}, {{ $er->grade?->student?->first_name }}</strong> &middot;
                        <span class="badge bg-crimson-subtle">{{ $er->grade?->subject_code }}</span>
                        ({{ $er->grade?->period?->school_year }} {{ $er->grade?->period?->semester }})
                        @if (!($er->grade?->period?->is_current ?? false))
                            <span class="badge bg-secondary ms-1">Archived</span>
                        @endif
                    </div>
                    <div class="p-3 rounded-3 bg-light border small text-secondary">{!! nl2br(e($er->reason)) !!}</div>
                    <div class="d-flex flex-wrap gap-2">
                        <input name="note" placeholder="Dean note (optional)" class="form-control form-control-sm flex-grow-1" style="min-width:200px;">
                        <button name="decision" value="approve" class="btn btn-sm btn-success fw-medium">Approve &amp; Re-open</button>
                        <button name="decision" value="reject" class="btn btn-sm btn-danger fw-medium">Reject</button>
                    </div>
                </form>
            @empty
                <div class="p-4 text-muted small">No pending edit permission requests.</div>
            @endforelse
        </div>
    </div>

    <div class="card card-crimson overflow-hidden">
        <div class="card-header card-header-crimson py-3 px-4">
            <i class="bi bi-chat-left-text-fill me-2"></i>Student Complaints / Grade Change Requests ({{ $requests->count() }})
        </div>
        <div class="list-group list-group-flush">
            @forelse ($requests as $r)
                <form method="POST" action="{{ route('dean.requests.resolve', $r->id) }}" class="list-group-item p-3 px-4 vstack gap-2">
                    @csrf
                    <div class="small">
                        <span class="fw-semibold">{{ $r->student?->last_name }}, {{ $r->student?->first_name }}</span> &middot;
                        {{ $r->grade?->subject_code }} ({{ number_format((float)($r->grade?->final_rating ?? 0), 2) }}%) &middot;
                        Teacher: <strong>{{ $r->grade?->faculty?->full_name ?? '-' }}</strong> &middot;
                        <span class="badge {{ $r->type === 'correction' ? 'bg-warning text-dark' : 'bg-crimson-subtle' }} text-uppercase">{{ $r->type }}</span>
                    </div>
                    <div class="p-3 rounded-3 bg-light border small text-secondary">{!! nl2br(e($r->message)) !!}</div>
                    <div class="d-flex flex-wrap gap-2">
                        <input name="note" placeholder="Response to student" class="form-control form-control-sm flex-grow-1" style="min-width:200px;">
                        <button name="decision" value="approve" class="btn btn-sm btn-success fw-medium">Approve</button>
                        <button name="decision" value="reject" class="btn btn-sm btn-danger fw-medium">Reject</button>
                    </div>
                    <div class="text-muted" style="font-size:0.74rem;">Approving a correction activates/re-opens the grade for the instructor as a draft.</div>
                </form>
            @empty
                <div class="p-4 text-muted small">No pending requests.</div>
            @endforelse
        </div>
    </div>

    <div class="card card-crimson overflow-hidden">
        <div class="card-header card-header-crimson py-3 px-4">
            <i class="bi bi-bar-chart-fill me-2"></i>Analytics (Approved Grades &middot; Passing 60% / 3.00)
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light text-uppercase text-secondary" style="font-size:0.74rem;">
                    <tr><th class="px-4 py-3">Subject</th><th class="px-3 py-3">Records</th><th class="px-3 py-3">Average</th><th class="px-4 py-3">Pass rate</th></tr>
                </thead>
                <tbody>
                @forelse ($stats as $s)
                    <tr>
                        <td class="px-4 py-3 fw-semibold">{{ $s->subject_code }}</td>
                        <td class="px-3 py-3">{{ $s->n }}</td>
                        <td class="px-3 py-3">{{ $s->avg }}%</td>
                        <td class="px-4 py-3">{{ $s->n > 0 ? round($s->passed / $s->n * 100) : 0 }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-4 text-muted">No approved grades yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
