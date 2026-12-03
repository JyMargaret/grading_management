@extends('layouts.app')

@section('title', 'Administrator Settings')

@section('content')
<div class="row g-4">
    {{-- System Settings: Active School Year & Semester --}}
    <div class="col-12">
        <div class="card card-crimson">
            <div class="card-header card-header-crimson d-flex flex-wrap justify-content-between align-items-center gap-2 py-3 px-4">
                <span><i class="bi bi-gear-fill me-2"></i>System Settings &ndash; Active School Year &amp; Semester</span>
                <a href="{{ route('admin.archive') }}" class="btn btn-sm btn-outline-crimson">
                    <i class="bi bi-archive-fill me-1"></i>View Archived Semesters
                </a>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 align-items-center">
                    <div class="col-lg-6">
                        <div class="p-3 rounded-3 border bg-light">
                            <div class="small text-uppercase text-muted fw-semibold">Currently Active Semester</div>
                            <div class="h5 fw-bold text-crimson mb-1">
                                {{ $currentPeriod ? "{$currentPeriod->school_year} &ndash; {$currentPeriod->semester} Sem" : 'None Selected' }}
                            </div>
                            <div class="small text-muted">
                                Changing the active semester automatically moves previous semesters' handled subjects and enrolled students to <strong>Archive</strong>.
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <form method="POST" action="{{ route('admin.periods.switch') }}" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-sm-8">
                                <label class="form-label small fw-semibold text-uppercase">Switch Active School Year &amp; Semester</label>
                                <select name="period_id" class="form-select">
                                    @foreach ($periods as $p)
                                        <option value="{{ $p->id }}" {{ $p->is_current ? 'selected' : '' }}>
                                            {{ $p->school_year }} &ndash; {{ $p->semester }} Sem {{ $p->is_current ? '(Active)' : '(Archived)' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-4">
                                <button class="btn btn-crimson w-100">Apply Setting</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Teacher Edit Permission Requests (Locked / Archived Grades) --}}
    <div class="col-lg-6">
        <div class="card card-crimson overflow-hidden h-100">
            <div class="card-header card-header-crimson py-3 px-4">
                <i class="bi bi-unlock-fill me-2"></i>Teacher Grade Edit Permission Requests ({{ $pendingEditRequests->count() }})
            </div>
            <div class="list-group list-group-flush">
                @forelse ($pendingEditRequests as $er)
                    <form method="POST" action="{{ route('admin.edit_requests.resolve', $er->id) }}" class="list-group-item p-3 px-4 vstack gap-2">
                        @csrf
                        <div class="small">
                            <strong>{{ $er->faculty?->full_name }}</strong> wants to edit
                            <strong>{{ $er->grade?->student?->last_name }}, {{ $er->grade?->student?->first_name }}</strong>
                            in <span class="badge bg-crimson-subtle">{{ $er->grade?->subject_code }}</span>
                            <span class="text-muted">({{ $er->grade?->period?->school_year }} {{ $er->grade?->period?->semester }})</span>
                            @if (!($er->grade?->period?->is_current ?? false))
                                <span class="badge bg-secondary ms-1">Archived</span>
                            @endif
                        </div>
                        <div class="p-2 rounded bg-light border small text-secondary">Reason: {{ $er->reason }}</div>
                        <div class="d-flex flex-wrap gap-2">
                            <input name="note" placeholder="Admin note (optional)" class="form-control form-control-sm flex-grow-1">
                            <button name="decision" value="approve" class="btn btn-sm btn-success">Approve &amp; Re-open</button>
                            <button name="decision" value="reject" class="btn btn-sm btn-danger">Reject</button>
                        </div>
                    </form>
                @empty
                    <div class="p-4 text-muted small">No pending edit permission requests.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Student Complaints & Grade Appeals (Routed to Admin, Dean & Subject Teacher) --}}
    <div class="col-lg-6">
        <div class="card card-crimson overflow-hidden h-100">
            <div class="card-header card-header-crimson py-3 px-4">
                <i class="bi bi-exclamation-circle-fill me-2"></i>Student Complaints &amp; Appeals ({{ $pendingComplaints->count() }})
            </div>
            <div class="list-group list-group-flush">
                @forelse ($pendingComplaints as $c)
                    <form method="POST" action="{{ route('admin.complaints.resolve', $c->id) }}" class="list-group-item p-3 px-4 vstack gap-2">
                        @csrf
                        <div class="small">
                            <strong>{{ $c->student?->last_name }}, {{ $c->student?->first_name }}</strong> &middot;
                            <span class="badge bg-crimson-subtle">{{ $c->grade?->subject_code }}</span>
                            ({{ number_format((float)($c->grade?->final_rating ?? 0), 2) }}%) &middot;
                            Teacher: <strong>{{ $c->grade?->faculty?->full_name ?? '-' }}</strong>
                            <span class="badge {{ $c->type === 'correction' ? 'bg-warning text-dark' : 'bg-info text-dark' }} text-uppercase ms-1">{{ $c->type }}</span>
                        </div>
                        <div class="p-2 rounded bg-light border small text-secondary">{{ $c->message }}</div>
                        <div class="d-flex flex-wrap gap-2">
                            <input name="note" placeholder="Admin response" class="form-control form-control-sm flex-grow-1">
                            <button name="decision" value="approve" class="btn btn-sm btn-success">Approve &amp; Unlock</button>
                            <button name="decision" value="reject" class="btn btn-sm btn-danger">Reject</button>
                        </div>
                    </form>
                @empty
                    <div class="p-4 text-muted small">No pending student complaints.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Course Assignments & Subject Enrollment --}}
    <div class="col-lg-7">
        <div class="card card-crimson overflow-hidden h-100">
            <div class="card-header card-header-crimson py-3 px-4">
                <i class="bi bi-book-half me-2"></i>Course Assignments (Active &amp; Past Semesters)
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.assignments.store') }}" class="row g-2 mb-3">
                    @csrf
                    <div class="col-md-4">
                        <select name="faculty_id" required class="form-select form-select-sm">
                            <option value="">-- Faculty --</option>
                            @foreach ($facultyList as $f)
                                <option value="{{ $f->id }}">{{ $f->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input name="subject_code" placeholder="CS 312" required class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <input name="subject_title" placeholder="Subject Title" required class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <select name="period_id" required class="form-select form-select-sm">
                            @foreach ($periods as $p)
                                <option value="{{ $p->id }}" {{ $p->is_current ? 'selected' : '' }}>{{ $p->school_year }} {{ $p->semester }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-1">
                        <button class="btn btn-crimson btn-sm w-100">Add</button>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light text-uppercase text-secondary" style="font-size:0.72rem;">
                            <tr><th>Subject</th><th>Faculty</th><th>Period</th><th class="text-center">Enrolled</th><th class="text-end">Action</th></tr>
                        </thead>
                        <tbody>
                        @forelse ($assignments as $ca)
                            <tr>
                                <td><span class="badge bg-crimson-subtle me-1">{{ $ca->subject_code }}</span> {{ $ca->subject_title }}</td>
                                <td>{{ $ca->faculty?->full_name ?? '-' }}</td>
                                <td>
                                    {{ $ca->period?->school_year }} {{ $ca->period?->semester }}
                                    @if ($ca->period?->is_current)
                                        <span class="badge bg-success-subtle text-success ms-1">Active</span>
                                    @else
                                        <span class="badge bg-secondary ms-1">Archived</span>
                                    @endif
                                </td>
                                <td class="text-center fw-semibold">{{ $ca->enrollments_count }}</td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('admin.assignments.destroy', $ca->id) }}" class="d-inline"
                                          onsubmit="return confirm('Remove this course assignment?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-link text-danger p-0 text-decoration-none">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted py-3">No course assignments yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Enroll Student to Subject (Based on Active Semester) --}}
    <div class="col-lg-5">
        <div class="card card-crimson h-100">
            <div class="card-header card-header-crimson py-3 px-4">
                <i class="bi bi-person-check-fill me-2"></i>Enroll Student in Subject (Active Semester)
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.enrollments.store') }}" class="vstack gap-3">
                    @csrf
                    <div>
                        <label class="form-label small fw-semibold text-uppercase">Active Subject</label>
                        <select name="assignment_id" required class="form-select">
                            <option value="">-- Select Subject --</option>
                            @foreach ($activeAssignments as $ca)
                                <option value="{{ $ca->id }}">{{ $ca->subject_code }} - {{ $ca->subject_title }} ({{ $ca->faculty?->full_name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold text-uppercase">Student</label>
                        <select name="student_id" required class="form-select">
                            <option value="">-- Select Student --</option>
                            @foreach ($allStudents as $s)
                                <option value="{{ $s->id }}">{{ $s->student_id }} &ndash; {{ $s->last_name }}, {{ $s->first_name }} ({{ $s->course }})</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn-crimson w-100">Enroll Student in Subject</button>
                </form>

                <hr class="my-4">
                <h3 class="h6 fw-bold text-crimson mb-2">Add New School Year / Semester</h3>
                <form method="POST" action="{{ route('admin.periods.store') }}" class="row g-2">
                    @csrf
                    <div class="col-5"><input name="school_year" placeholder="2025-2026" required class="form-control form-control-sm"></div>
                    <div class="col-4">
                        <select name="semester" class="form-select form-select-sm">
                            <option>1st</option><option>2nd</option><option>Summer</option>
                        </select>
                    </div>
                    <div class="col-3"><button class="btn btn-outline-crimson btn-sm w-100">Add</button></div>
                </form>
            </div>
        </div>
    </div>

    {{-- User Accounts --}}
    <div class="col-lg-4">
        <div class="card card-crimson h-100">
            <div class="card-header card-header-crimson py-3 px-4">
                <i class="bi bi-person-plus-fill me-2"></i>Create User Account
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.users.store') }}" class="vstack gap-2">
                    @csrf
                    <div>
                        <label class="form-label small fw-semibold text-uppercase mb-1">Full name</label>
                        <input name="full_name" required class="form-control form-control-sm">
                    </div>
                    <div>
                        <label class="form-label small fw-semibold text-uppercase mb-1">Username</label>
                        <input name="username" required class="form-control form-control-sm">
                    </div>
                    <div>
                        <label class="form-label small fw-semibold text-uppercase mb-1">Temporary password (min 8)</label>
                        <input type="password" name="password" required minlength="8" class="form-control form-control-sm">
                    </div>
                    <div>
                        <label class="form-label small fw-semibold text-uppercase mb-1">Role</label>
                        <select name="role" class="form-select form-select-sm">
                            @foreach (\App\Models\User::ROLE_LABELS as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold text-uppercase mb-1">Department</label>
                        <input name="department" class="form-control form-control-sm">
                    </div>
                    <div>
                        <label class="form-label small fw-semibold text-uppercase mb-1">Student No. (students only)</label>
                        <input name="student_no" placeholder="2024-00101" class="form-control form-control-sm">
                    </div>
                    <button class="btn btn-crimson btn-sm w-100 mt-2">Create account</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card card-crimson overflow-hidden h-100">
            <div class="card-header card-header-crimson py-3 px-4">
                <i class="bi bi-people-fill me-2"></i>User Accounts
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-uppercase text-secondary" style="font-size:0.72rem;">
                        <tr><th class="px-4 py-2">User</th><th class="px-3 py-2">Role</th><th class="px-3 py-2">Status</th><th class="px-4 py-2 text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($users as $u)
                        @php $self = ($u->id === auth()->id()); @endphp
                        <tr>
                            <td class="px-4 py-2">
                                <div class="fw-semibold">{{ $u->full_name }}</div>
                                <div class="text-muted" style="font-size:0.74rem;">{{ $u->username }}</div>
                            </td>
                            <td class="px-3 py-2">
                                <form method="POST" action="{{ route('admin.users.role', $u->id) }}" class="d-flex gap-2 align-items-center">
                                    @csrf
                                    <select name="role" {{ $self ? 'disabled' : '' }} class="form-select form-select-sm" style="max-width:180px;">
                                        @foreach (\App\Models\User::ROLE_LABELS as $k => $v)
                                            <option value="{{ $k }}" {{ $u->role === $k ? 'selected' : '' }}>{{ $v }}</option>
                                        @endforeach
                                    </select>
                                    @if (!$self)
                                        <button class="btn btn-sm btn-outline-crimson">Save</button>
                                    @endif
                                </form>
                            </td>
                            <td class="px-3 py-2">
                                <span class="badge {{ $u->is_active ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                    {{ $u->is_active ? 'Active' : 'Deactivated' }}
                                </span>
                            </td>
                            <td class="px-4 py-2 text-end">
                                @if (!$self)
                                    <form method="POST" action="{{ route('admin.users.toggle', $u->id) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm {{ $u->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                            {{ $u->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Audit Log & Backup --}}
    <div class="col-lg-7">
        <div class="card card-crimson overflow-hidden h-100">
            <div class="card-header card-header-crimson py-3 px-4">
                <i class="bi bi-shield-check me-2"></i>Audit Log (latest 20)
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0" style="font-size:0.78rem;">
                    <thead class="table-light text-uppercase text-secondary">
                        <tr><th class="px-3 py-2">When</th><th class="px-3 py-2">User</th><th class="px-3 py-2">Action</th><th class="px-3 py-2">Details</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($logs as $l)
                        <tr>
                            <td class="px-3 py-2 text-muted">{{ $l->created_at }}</td>
                            <td class="px-3 py-2">{{ $l->user?->username ?? '-' }}</td>
                            <td class="px-3 py-2 fw-semibold text-crimson">{{ $l->action }}</td>
                            <td class="px-3 py-2">{{ $l->details }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-crimson p-4 h-100">
            <h2 class="h6 fw-bold text-crimson mb-2"><i class="bi bi-database-fill-down me-2"></i>Database Backup</h2>
            <p class="small text-muted mb-2">Run from WSL or your Kali Linux VM:</p>
            @if ($dbDriver === 'pgsql')
                <pre class="bg-dark text-light rounded-3 p-3 small mb-0">pg_dump -h {{ config('database.connections.pgsql.host') }} -U {{ config('database.connections.pgsql.username') }} {{ config('database.connections.pgsql.database') }} &gt; ~/backup_$(date +%F).sql</pre>
            @else
                <pre class="bg-dark text-light rounded-3 p-3 small mb-0">mysqldump -h {{ config('database.connections.mysql.host') }} -u {{ config('database.connections.mysql.username') }} -p {{ config('database.connections.mysql.database') }} &gt; ~/grading_management_$(date +%F).sql</pre>
            @endif
        </div>
    </div>
</div>
@endsection
