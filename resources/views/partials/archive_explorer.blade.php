@php
    $isAdmin = ($mode ?? 'faculty') === 'admin';
    $baseRoute = $isAdmin ? 'admin.archive' : 'faculty.archive';
    $exportRoute = $isAdmin ? 'admin.archive.export' : 'faculty.grade_sheet.export';

    $upUrl = null;
    if ($selectedFile && $selectedPeriod) {
        $upUrl = route($baseRoute, ['year' => $selectedYear, 'period_id' => $selectedPeriod->id, 'view' => $viewMode]);
    } elseif ($selectedPeriod) {
        $upUrl = route($baseRoute, ['year' => $selectedYear, 'view' => $viewMode]);
    } elseif ($selectedYear !== null || $search !== '') {
        $upUrl = route($baseRoute, ['view' => $viewMode]);
    }
@endphp

<style>
    .explorer-shell {
        background: #fff;
        border: 1px solid var(--crimson-border);
        border-radius: 1rem;
        box-shadow: 0 6px 22px rgba(127, 29, 29, 0.06);
        overflow: hidden;
    }
    .explorer-topbar {
        background: linear-gradient(90deg, #fffafa, #fff1f2);
        border-bottom: 1px solid var(--crimson-border);
    }
    .explorer-breadcrumb {
        background: #fff;
        border: 1px solid #ead2d6;
        border-radius: 0.6rem;
        padding: 0.35rem 0.75rem;
        font-size: 0.82rem;
    }
    .folder-card, .file-card {
        display: block;
        text-decoration: none;
        color: inherit;
        background: #fff;
        border: 1px solid #eed5d9;
        border-radius: 0.9rem;
        padding: 1rem;
        transition: all 0.15s ease;
        height: 100%;
    }
    .folder-card:hover, .file-card:hover {
        border-color: #991b1b;
        background: #fff8f8;
        transform: translateY(-2px);
        box-shadow: 0 6px 14px rgba(153, 27, 27, 0.08);
    }
    .folder-icon {
        width: 44px;
        height: 44px;
        border-radius: 0.75rem;
        background: #fee2e2;
        color: #991b1b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
    }
    .excel-file-icon {
        width: 44px;
        height: 44px;
        border-radius: 0.75rem;
        background: #dcfce7;
        color: #15803d;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
    }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h1 class="h4 fw-bold text-crimson mb-0">
            <i class="bi bi-folder2-open me-2"></i>Archive File Explorer
        </h1>
        <p class="text-muted small mb-0">
            Browse archived school years, semesters, and `.xls` grading sheet files.
            {{ $isAdmin ? 'Admin can activate any archived grade for editing.' : 'Ask Dean or Admin permission to unlock an archived grade for editing.' }}
        </p>
    </div>
    <form method="GET" action="{{ route($baseRoute) }}" class="d-flex gap-2 align-items-center">
        <input type="hidden" name="view" value="{{ $viewMode }}">
        <div class="input-group input-group-sm" style="width:270px;">
            <span class="input-group-text bg-white"><i class="bi bi-search text-crimson"></i></span>
            <input type="text" name="q" value="{{ $search }}" placeholder="Search subject, teacher, year..." class="form-control">
            @if ($search !== '')
                <a href="{{ route($baseRoute, ['view' => $viewMode]) }}" class="btn btn-outline-secondary">Clear</a>
            @endif
        </div>
    </form>
</div>

<div class="explorer-shell mb-4">
    {{-- Explorer Address & Action Bar --}}
    <div class="explorer-topbar p-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
            @if ($upUrl)
                <a href="{{ $upUrl }}" class="btn btn-sm btn-outline-crimson" title="Up one level">
                    <i class="bi bi-arrow-up"></i>
                </a>
            @else
                <button type="button" class="btn btn-sm btn-outline-secondary" disabled><i class="bi bi-arrow-up"></i></button>
            @endif

            <nav class="explorer-breadcrumb d-flex flex-wrap align-items-center gap-1 flex-grow-1">
                <i class="bi bi-hdd-stack-fill text-crimson me-1"></i>
                <a href="{{ route($baseRoute, ['view' => $viewMode]) }}" class="text-crimson fw-semibold text-decoration-none">Archive</a>
                @if ($selectedYear !== null)
                    <span class="text-muted">/</span>
                    <a href="{{ route($baseRoute, ['year' => $selectedYear, 'view' => $viewMode]) }}" class="text-crimson fw-semibold text-decoration-none">{{ $selectedYear }}</a>
                @endif
                @if ($selectedPeriod)
                    <span class="text-muted">/</span>
                    <a href="{{ route($baseRoute, ['year' => $selectedYear, 'period_id' => $selectedPeriod->id, 'view' => $viewMode]) }}" class="text-crimson fw-semibold text-decoration-none">{{ $selectedPeriod->semester }} Sem</a>
                @endif
                @if ($selectedFile)
                    <span class="text-muted">/</span>
                    <span class="fw-semibold text-dark">{{ $selectedFile->subject_code }}_{{ preg_replace('/[^A-Za-z0-9]+/', '_', $selectedFile->subject_title) }}.xls</span>
                @elseif ($search !== '')
                    <span class="text-muted">/</span>
                    <span class="text-muted">Search: "{{ $search }}"</span>
                @endif
            </nav>
        </div>

        @if (!$selectedFile && ($selectedPeriod || $search !== ''))
            <div class="btn-group btn-group-sm">
                <a href="{{ request()->fullUrlWithQuery(['view' => 'grid']) }}"
                   class="btn {{ $viewMode === 'grid' ? 'btn-crimson' : 'btn-outline-crimson' }}" title="Grid view">
                    <i class="bi bi-grid-fill"></i>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['view' => 'list']) }}"
                   class="btn {{ $viewMode === 'list' ? 'btn-crimson' : 'btn-outline-crimson' }}" title="List view">
                    <i class="bi bi-list-ul"></i>
                </a>
            </div>
        @endif
    </div>

    <div class="p-4">
        {{-- LEVEL 4: Opened .xls File Preview --}}
        @if ($selectedFile)
            @php
                $enrolled = $selectedFile->students;
                $hasReopened = $fileGrades->contains(fn ($g) => (bool)$g->is_reopened && in_array($g->status, ['draft', 'rejected'], true));
            @endphp
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-3 border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <div class="excel-file-icon"><i class="bi bi-file-earmark-spreadsheet-fill"></i></div>
                    <div>
                        <div class="fw-bold text-dark">{{ $selectedFile->subject_code }} &ndash; {{ $selectedFile->subject_title }}</div>
                        <div class="small text-muted">
                            School Year: <strong>{{ $selectedFile->period?->school_year }} {{ $selectedFile->period?->semester }} Sem</strong> &middot;
                            Teacher: <strong>{{ $selectedFile->faculty?->full_name ?? '-' }}</strong> &middot;
                            Students: <strong>{{ $enrolled->count() }}</strong>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 no-print">
                    @if (!$isAdmin && $hasReopened)
                        <a href="{{ route('faculty.grade_entry', ['assignment_id' => $selectedFile->id, 'reopened_only' => 1]) }}" class="btn btn-sm btn-crimson">
                            <i class="bi bi-pencil-square me-1"></i>Edit Re-opened Grades
                        </a>
                    @endif
                    <a href="{{ route($exportRoute, ['assignment_id' => $selectedFile->id]) }}" class="btn btn-sm btn-success">
                        <i class="bi bi-download me-1"></i>Download .xls
                    </a>
                    <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-printer-fill me-1"></i>Print
                    </button>
                </div>
            </div>

            <div class="table-responsive border rounded-3">
                <table class="table table-bordered table-hover align-middle mb-0 small">
                    <thead style="background:#991b1b; color:#fff; font-size:0.74rem;">
                        <tr class="text-center">
                            <th>#</th>
                            <th class="text-start">Student ID</th>
                            <th class="text-start">Student Name</th>
                            <th>{{ $fileComponents['mt_weight']['label'] }} ({{ (float)$fileComponents['mt_weight']['weight'] }}%)</th>
                            <th>{{ $fileComponents['ft_weight']['label'] }} ({{ (float)$fileComponents['ft_weight']['weight'] }}%)</th>
                            <th>Final Rating</th>
                            <th>GP</th>
                            <th>Remarks</th>
                            <th>Status</th>
                            <th class="no-print">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($enrolled as $idx => $s)
                        @php
                            $g = $fileGrades->get($s->id);
                            $pendingPerm = $g && in_array($g->id, $pendingEditGradeIds, true);
                        @endphp
                        <tr>
                            <td class="text-center fw-semibold bg-light">{{ $idx + 1 }}</td>
                            <td>{{ $s->student_id }}</td>
                            <td class="fw-medium">{{ $s->last_name }}, {{ $s->first_name }}</td>
                            <td class="text-center">{{ $g ? number_format((float)$g->mt_grade, 2) . '%' : '-' }}</td>
                            <td class="text-center">{{ $g ? number_format((float)$g->ft_grade, 2) . '%' : '-' }}</td>
                            <td class="text-center fw-bold text-crimson">{{ $g ? number_format((float)$g->final_rating, 2) . '%' : '-' }}</td>
                            <td class="text-center">{{ $g ? number_format((float)$g->grade_point, 2) : '-' }}</td>
                            <td class="text-center">
                                @if ($g)
                                    <span class="badge {{ $g->remarks === 'Passed' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ $g->remarks }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($g)
                                    <span class="badge {{ $g->is_reopened ? 'bg-warning text-dark' : 'bg-secondary' }}">
                                        {{ $g->is_reopened ? 'Re-opened' : ucfirst($g->status) }}
                                    </span>
                                @else
                                    <span class="text-muted">Empty</span>
                                @endif
                            </td>
                            <td class="text-center no-print text-nowrap">
                                @if ($isAdmin)
                                    @if ($g && !$g->is_reopened)
                                        <form method="POST" action="{{ route('admin.grades.reopen', $g->id) }}" class="d-inline-flex gap-1">
                                            @csrf
                                            <input name="note" placeholder="Reason" class="form-control form-control-sm" style="width:120px;">
                                            <button class="btn btn-sm btn-outline-crimson py-0 px-2">Activate Edit</button>
                                        </form>
                                    @elseif ($g && $g->is_reopened)
                                        <span class="text-success fw-semibold">Open for Teacher</span>
                                    @endif
                                @else
                                    @if ($g && $g->is_reopened && in_array($g->status, ['draft', 'rejected'], true))
                                        <a href="{{ route('faculty.grade_entry', ['assignment_id' => $selectedFile->id, 'student_id' => $s->id]) }}" class="btn btn-sm btn-crimson py-0 px-2">Edit Now</a>
                                    @elseif ($g && $pendingPerm)
                                        <span class="badge bg-warning text-dark">Pending Perm</span>
                                    @elseif ($g)
                                        <button type="button" class="btn btn-sm btn-outline-crimson py-0 px-2"
                                                onclick="openArchivePermModal({{ $g->id }}, '{{ e($s->last_name . ', ' . $s->first_name . ' - ' . $selectedFile->subject_code) }}')">
                                            <i class="bi bi-unlock me-1"></i>Ask Permission
                                        </button>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted py-4">No students were enrolled in this archived file.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

        {{-- LEVEL 3: Files Inside Selected Semester Folder (or Search Results) --}}
        @elseif ($selectedPeriod || $search !== '')
            @if ($files->isEmpty())
                <div class="text-center text-muted py-5">
                    <i class="bi bi-folder-x display-6 d-block mb-2 text-crimson"></i>
                    No grading sheet files found in this folder.
                </div>
            @elseif ($viewMode === 'list')
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light text-uppercase text-secondary" style="font-size:0.72rem;">
                            <tr>
                                <th>File Name</th>
                                <th>Subject</th>
                                <th>Teacher</th>
                                <th>Period</th>
                                <th class="text-center">Students</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($files as $f)
                            @php $ca = $f['course']; @endphp
                            <tr>
                                <td>
                                    <a href="{{ route($baseRoute, ['file' => $ca->id, 'view' => $viewMode]) }}" class="fw-semibold text-dark text-decoration-none">
                                        <i class="bi bi-file-earmark-spreadsheet-fill text-success me-2"></i>{{ $f['filename'] }}
                                    </a>
                                    @if ($f['reopened_count'] > 0)
                                        <span class="badge bg-warning text-dark ms-1">{{ $f['reopened_count'] }} Re-opened</span>
                                    @endif
                                </td>
                                <td>{{ $ca->subject_code }} &ndash; {{ $ca->subject_title }}</td>
                                <td>{{ $ca->faculty?->full_name ?? '-' }}</td>
                                <td>{{ $ca->period?->school_year }} {{ $ca->period?->semester }}</td>
                                <td class="text-center">{{ $f['graded_count'] }} / {{ $f['enrolled_count'] }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route($baseRoute, ['file' => $ca->id, 'view' => $viewMode]) }}" class="btn btn-sm btn-outline-crimson py-0 px-2">Open</a>
                                    <a href="{{ route($exportRoute, ['assignment_id' => $ca->id]) }}" class="btn btn-sm btn-success py-0 px-2">.xls</a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="row g-3">
                    @foreach ($files as $f)
                        @php $ca = $f['course']; @endphp
                        <div class="col-md-6 col-xl-4">
                            <div class="file-card d-flex flex-column justify-content-between gap-3">
                                <a href="{{ route($baseRoute, ['file' => $ca->id, 'view' => $viewMode]) }}" class="text-decoration-none text-dark d-flex gap-3 align-items-start">
                                    <div class="excel-file-icon flex-shrink-0"><i class="bi bi-file-earmark-spreadsheet-fill"></i></div>
                                    <div class="overflow-hidden">
                                        <div class="fw-semibold text-truncate" title="{{ $f['filename'] }}">{{ $f['filename'] }}</div>
                                        <div class="small text-crimson fw-medium">{{ $ca->subject_code }} &ndash; {{ $ca->subject_title }}</div>
                                        <div class="text-muted" style="font-size:0.74rem;">
                                            {{ $ca->faculty?->full_name ?? '-' }} &middot; {{ $ca->period?->school_year }} {{ $ca->period?->semester }}
                                        </div>
                                    </div>
                                </a>
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top small">
                                    <span class="text-muted">
                                        {{ $f['enrolled_count'] }} students &middot; {{ $f['graded_count'] }} graded
                                        @if ($f['reopened_count'] > 0)
                                            <span class="badge bg-warning text-dark ms-1">Re-opened</span>
                                        @endif
                                    </span>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route($baseRoute, ['file' => $ca->id, 'view' => $viewMode]) }}" class="btn btn-sm btn-outline-crimson py-0 px-2">Open</a>
                                        <a href="{{ route($exportRoute, ['assignment_id' => $ca->id]) }}" class="btn btn-sm btn-success py-0 px-2" title="Download Excel">.xls</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

        {{-- LEVEL 2: Semester Folders Inside Selected School Year --}}
        @elseif ($selectedYear !== null)
            <div class="row g-3">
                @forelse ($semesters as $sem)
                    @php $p = $sem['period']; @endphp
                    <div class="col-sm-6 col-lg-4">
                        <a href="{{ route($baseRoute, ['year' => $selectedYear, 'period_id' => $p->id, 'view' => $viewMode]) }}" class="folder-card d-flex align-items-center gap-3">
                            <div class="folder-icon flex-shrink-0"><i class="bi bi-folder-fill"></i></div>
                            <div>
                                <div class="fw-bold text-dark">{{ $p->semester }} Semester</div>
                                <div class="small text-muted">{{ $sem['files'] }} subject file(s) &middot; {{ $sem['students'] }} student(s)</div>
                            </div>
                        </a>
                    </div>
                @empty
                    <div class="col-12 text-center text-muted py-4">No archived semesters in this school year.</div>
                @endforelse
            </div>

        {{-- LEVEL 1: Root School Year Folders --}}
        @else
            @if ($years->isEmpty())
                <div class="text-center text-muted py-5">
                    <i class="bi bi-folder2 display-5 d-block mb-2 text-crimson"></i>
                    No archived folders yet. Once the Administrator switches to a new School Year / Semester, previous semesters appear here as folders &amp; `.xls` files.
                </div>
            @else
                <div class="row g-3">
                    @foreach ($years as $y)
                        <div class="col-sm-6 col-lg-4">
                            <a href="{{ route($baseRoute, ['year' => $y['year'], 'view' => $viewMode]) }}" class="folder-card d-flex align-items-center gap-3">
                                <div class="folder-icon flex-shrink-0"><i class="bi bi-folder-fill"></i></div>
                                <div>
                                    <div class="fw-bold text-dark">SY {{ $y['year'] }}</div>
                                    <div class="small text-muted">{{ $y['semesters'] }} semester(s) &middot; {{ $y['files'] }} `.xls` file(s)</div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</div>

@if ($complaints->isNotEmpty())
    <div class="card card-crimson overflow-hidden">
        <div class="card-header card-header-crimson py-3 px-4">
            <i class="bi bi-exclamation-diamond-fill me-2"></i>Archived Period Student Complaints
        </div>
        <div class="list-group list-group-flush small">
            @foreach ($complaints as $comp)
                <div class="list-group-item p-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <strong>{{ $comp->student?->last_name }}, {{ $comp->student?->first_name }}</strong> &middot;
                        <span class="badge bg-crimson-subtle">{{ $comp->grade?->subject_code }}</span>
                        ({{ $comp->grade?->period?->school_year }} {{ $comp->grade?->period?->semester }})
                        <div class="text-muted mt-1">{{ $comp->message }}</div>
                    </div>
                    <span class="badge {{ $comp->status === 'pending' ? 'bg-warning text-dark' : ($comp->status === 'approved' ? 'bg-success' : 'bg-danger') }}">
                        {{ ucfirst($comp->status) }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>
@endif

@if (!$isAdmin)
    <div class="modal fade" id="archivePermModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form method="POST" id="archivePermForm">
                    @csrf
                    <div class="modal-header text-white" style="background:#991b1b;">
                        <h5 class="modal-title fw-semibold">Request Permission to Edit Archived Grade</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body vstack gap-3">
                        <div class="small text-muted">
                            This grade belongs to an archived `.xls` file. Your request will be sent to the <strong>Dean and Administrator</strong> to unlock it for editing.
                        </div>
                        <div class="fw-semibold text-crimson" id="archivePermTarget"></div>
                        <textarea name="reason" rows="3" required placeholder="Reason for grade correction / student complaint reference" class="form-control"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-crimson">Send Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
