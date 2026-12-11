@extends('layouts.app')

@section('title', 'Excel Grading Sheet')

@push('styles')
<style>
    .excel-toolbar {
        background: #fff;
        border: 1px solid var(--crimson-border);
        border-radius: 0.9rem;
    }
    .excel-formula-bar {
        background: #fffafa;
        border: 1px solid var(--crimson-border);
        border-radius: 0.65rem;
        font-size: 0.78rem;
    }
    .excel-wrap {
        border: 1px solid #d9aeb5;
        border-radius: 0.85rem;
        overflow: auto;
        max-height: 70vh;
        background: #fff;
        box-shadow: 0 6px 20px rgba(127, 29, 29, 0.07);
    }
    .excel-table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
        min-width: 1420px;
        font-size: 0.80rem;
    }
    .excel-table th, .excel-table td {
        border-right: 1px solid #ead2d6;
        border-bottom: 1px solid #ead2d6;
        vertical-align: middle;
        padding: 0;
    }
    .excel-table thead th {
        position: sticky;
        z-index: 3;
        text-align: center;
        font-weight: 600;
        white-space: nowrap;
    }
    .excel-row-letters th {
        top: 0;
        background: #f8e9eb;
        color: #7f1d1d;
        font-size: 0.70rem;
        padding: 0.25rem 0.4rem;
        border-bottom: 1px solid #dfb7bd;
    }
    .excel-row-groups th {
        top: 23px;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 0.4rem 0.5rem;
        color: #fff;
    }
    .excel-row-cols th {
        top: 52px;
        background: #fff5f5;
        color: #5c0f14;
        font-size: 0.72rem;
        padding: 0.45rem 0.45rem;
        border-bottom: 2px solid #991b1b;
    }
    .excel-sticky-col {
        position: sticky;
        left: 0;
        z-index: 2;
        background: #fff;
    }
    .excel-sticky-col-2 {
        position: sticky;
        left: 44px;
        z-index: 2;
        background: #fff;
    }
    thead .excel-sticky-col, thead .excel-sticky-col-2 {
        z-index: 5 !important;
    }
    .excel-rownum {
        width: 44px;
        min-width: 44px;
        text-align: center;
        background: #fdf2f3 !important;
        color: #7f1d1d;
        font-weight: 600;
        font-size: 0.75rem;
    }
    .excel-student-col {
        min-width: 210px;
        padding: 0.35rem 0.6rem !important;
    }
    .excel-table tbody tr:hover td {
        background-color: #fff8f8;
    }
    .excel-cell {
        position: relative;
        min-width: 82px;
    }
    .excel-input {
        width: 100%;
        border: 0;
        background: transparent;
        text-align: center;
        padding: 0.5rem 0.35rem;
        font-size: 0.80rem;
        color: #2b1114;
        outline: none;
    }
    .excel-input:focus {
        background: #fff;
        box-shadow: inset 0 0 0 2px #b91c1c;
    }
    .excel-input:disabled {
        background: #f8f9fa;
        color: #6c757d;
        cursor: not-allowed;
    }
    .excel-computed {
        background: #fff5f5 !important;
        font-weight: 600;
        text-align: center;
        padding: 0.4rem 0.45rem !important;
        color: #7f1d1d;
        white-space: nowrap;
    }
    .excel-cell-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.25rem;
        padding: 0.15rem 0.35rem;
    }
    .btn-item-edit {
        font-size: 0.68rem;
        padding: 0.1rem 0.3rem;
        border-radius: 0.25rem;
        border: 1px solid #e2aeb6;
        background: #fff1f2;
        color: #88131a;
    }
    .btn-item-edit:hover {
        background: #991b1b;
        color: #fff;
        border-color: #991b1b;
    }
    .header-edit-label {
        background: transparent;
        border: 1px dashed transparent;
        border-radius: 0.25rem;
        text-align: center;
        font-weight: 600;
        font-size: 0.72rem;
        color: #5c0f14;
        width: 96px;
        padding: 0.1rem 0.2rem;
        outline: none;
    }
    .header-edit-label:hover, .header-edit-label:focus {
        background: #fff;
        border-color: #b91c1c;
    }
    .header-edit-weight {
        background: rgba(255, 255, 255, 0.85);
        border: 1px solid #e2aeb6;
        border-radius: 0.25rem;
        text-align: center;
        font-size: 0.70rem;
        font-weight: 600;
        color: #7f1d1d;
        width: 48px;
        padding: 0.05rem 0.15rem;
        outline: none;
    }
    .header-edit-weight:focus {
        border-color: #991b1b;
        background: #fff;
    }
    .group-edit-label {
        background: transparent;
        border: 1px dashed rgba(255, 255, 255, 0.35);
        border-radius: 0.25rem;
        color: #fff;
        font-size: 0.72rem;
        font-weight: 600;
        text-transform: uppercase;
        text-align: center;
        width: 110px;
        padding: 0.05rem 0.25rem;
        outline: none;
    }
    .group-edit-label:focus {
        background: rgba(0, 0, 0, 0.25);
        border-color: #fff;
    }
    .group-edit-weight {
        background: rgba(255, 255, 255, 0.18);
        border: 1px solid rgba(255, 255, 255, 0.45);
        border-radius: 0.25rem;
        color: #fff;
        font-size: 0.72rem;
        font-weight: 700;
        text-align: center;
        width: 52px;
        padding: 0.05rem 0.2rem;
        outline: none;
    }
    .group-edit-weight:focus {
        background: #fff;
        color: #7f1d1d;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
    <div>
        <h1 class="h4 fw-bold text-crimson mb-0">
            <i class="bi bi-file-earmark-spreadsheet-fill me-2"></i>Excel Grading Sheet
        </h1>
        <p class="text-muted small mb-0">Enter scores directly into the spreadsheet grid &middot; Passing Grade: <strong>60% (3.00)</strong></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if ($selectedCourse && !$isArchived)
            <button type="button" class="btn btn-outline-crimson btn-sm" data-bs-toggle="modal" data-bs-target="#enrollExistingModal">
                <i class="bi bi-person-check-fill me-1"></i>Add Existing Student
            </button>
            <button type="button" class="btn btn-outline-crimson btn-sm" data-bs-toggle="modal" data-bs-target="#studentModal" onclick="resetStudentModal()">
                <i class="bi bi-person-plus-fill me-1"></i>Register &amp; Enroll Student
            </button>
        @endif
        @if ($selectedCourse)
            <a href="{{ route('faculty.grade_sheet.export', ['assignment_id' => $selectedCourse->id]) }}" class="btn btn-success btn-sm fw-medium">
                <i class="bi bi-file-earmark-excel-fill me-1"></i>Export to Excel (.xls)
            </a>
        @endif
    </div>
</div>

@if ($focusStudent || $reopenedOnly)
    <div class="alert alert-danger d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-3 mb-3 small border" style="background:#fff1f2;border-color:#f1cfd4 !important;color:#7f1d1d;">
        <span>
            <i class="bi bi-person-check-fill me-1"></i>
            @if ($focusStudent)
                <strong>Focused Edit Mode:</strong> Showing only <strong>{{ $focusStudent->last_name }}, {{ $focusStudent->first_name }}</strong> ({{ $focusStudent->student_id }}) approved for editing.
            @else
                <strong>Re-opened Grades Mode:</strong> Showing only student grades approved for editing.
            @endif
        </span>
        <a href="{{ route('faculty.grade_entry', ['assignment_id' => $selectedCourse->id]) }}" class="btn btn-sm btn-outline-crimson">
            Show All Students
        </a>
    </div>
@elseif ($isArchived && $selectedCourse)
    <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-3 mb-3 small">
        <span>
            <i class="bi bi-archive-fill me-1"></i>
            <strong>Archived Semester ({{ $selectedCourse->period?->school_year }} {{ $selectedCourse->period?->semester }}):</strong>
            Grades are read-only unless re-opened by the <strong>Dean or Administrator</strong>.
        </span>
        <a href="{{ route('faculty.archive') }}" class="btn btn-sm btn-outline-dark">Back to Archive</a>
    </div>
@endif

{{-- Course Selector & Formula Bar --}}
<div class="excel-toolbar p-3 mb-3 shadow-sm">
    <div class="row g-3 align-items-center">
        <div class="col-lg-5">
            <form method="GET" action="{{ route('faculty.grade_entry') }}" class="d-flex align-items-center gap-2">
                <label class="small fw-semibold text-crimson text-nowrap mb-0">Course:</label>
                @if ($allMyCourses->isEmpty())
                    <span class="text-muted small">No assigned courses yet.</span>
                @else
                    <select name="assignment_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach ($allMyCourses as $c)
                            @php $arch = !($c->period?->is_current ?? false); @endphp
                            <option value="{{ $c->id }}" {{ $selectedCourse?->id === $c->id ? 'selected' : '' }}>
                                {{ $c->subject_code }} - {{ $c->subject_title }} ({{ $c->period?->school_year }} {{ $c->period?->semester }}){{ $arch ? ' [Archived]' : '' }}
                            </option>
                        @endforeach
                    </select>
                @endif
            </form>
        </div>
        <div class="col-lg-7">
            <div class="excel-formula-bar px-3 py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span id="formulaBarText">
                    <strong class="text-crimson"><i class="bi bi-calculator me-1"></i>fx:</strong>
                    MT ({{ $components['mt_exam']['weight'] }}/{{ $components['mt_quiz']['weight'] }}/{{ $components['mt_lab']['weight'] }}/{{ $components['mt_assign']['weight'] }})
                    &times; {{ $components['mt_weight']['weight'] }}% +
                    FT ({{ $components['ft_exam']['weight'] }}/{{ $components['ft_quiz']['weight'] }}/{{ $components['ft_lab']['weight'] }}/{{ $components['ft_assign']['weight'] }})
                    &times; {{ $components['ft_weight']['weight'] }}%
                </span>
                <span class="badge bg-crimson-subtle">Pass &ge; 60% (3.00)</span>
            </div>
        </div>
    </div>
</div>

@if (!$selectedCourse)
    <div class="card-crimson p-4 text-center">
        <p class="mb-0 text-muted">You have no assigned courses for the current academic period yet. Ask the Administrator to assign your courses.</p>
    </div>
@elseif ($students->isEmpty())
    <div class="card-crimson p-4 text-center">
        <p class="mb-2 text-muted">No students are enrolled in <strong>{{ $selectedCourse->subject_code }}</strong> ({{ $selectedCourse->period?->school_year }} {{ $selectedCourse->period?->semester }}) yet.</p>
        @if (!$isArchived)
            <div class="d-flex justify-content-center gap-2">
                <button type="button" class="btn btn-outline-crimson btn-sm" data-bs-toggle="modal" data-bs-target="#enrollExistingModal">
                    <i class="bi bi-person-check-fill me-1"></i>Add Existing Student
                </button>
                <button type="button" class="btn btn-crimson btn-sm" data-bs-toggle="modal" data-bs-target="#studentModal" onclick="resetStudentModal()">
                    <i class="bi bi-person-plus-fill me-1"></i>Register &amp; Enroll Student
                </button>
            </div>
        @endif
    </div>
@else
    <form method="POST" action="{{ route('faculty.grade_sheet.save') }}" id="excelSheetForm">
        @csrf
        <input type="hidden" name="assignment_id" value="{{ $selectedCourse->id }}">
        <input type="hidden" name="focus_student_id" value="{{ $focusStudent?->id ?? '' }}">
        <input type="hidden" name="reopened_only" value="{{ $reopenedOnly ? 1 : 0 }}">
        <input type="hidden" name="single_student_id" id="singleStudentId" value="">
        <input type="hidden" name="row_mode" id="rowMode" value="draft">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div class="d-flex flex-wrap align-items-center gap-2 small">
                <span class="text-muted"><i class="bi bi-pencil-square me-1"></i>Click <span class="badge bg-light text-dark border">E</span> / <span class="badge bg-light text-dark border">Q</span> / <span class="badge bg-light text-dark border">A</span> to enter Score &amp; Items, or click any header to edit.</span>
                <span class="badge bg-success-subtle text-success" id="sumTermBadge">Terms: 100%</span>
                <span class="badge bg-success-subtle text-success" id="sumMtBadge">MT: 100%</span>
                <span class="badge bg-success-subtle text-success" id="sumFtBadge">FT: 100%</span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if (!$isArchived)
                    <button type="submit" formaction="{{ route('faculty.grade_sheet.components') }}" class="btn btn-outline-crimson btn-sm">
                        <i class="bi bi-sliders me-1"></i>Save Headers &amp; Weights
                    </button>
                    <button type="submit" formaction="{{ route('faculty.grade_sheet.components') }}" name="reset_defaults" value="1"
                            class="btn btn-outline-secondary btn-sm" onclick="return confirm('Reset headers and weights to defaults (40/15/40/5 and 40/60)?');">
                        Reset Defaults
                    </button>
                @endif
                <button type="submit" class="btn btn-crimson btn-sm px-3" onclick="prepareBatchSave()">
                    <i class="bi bi-save2-fill me-1"></i>Save All Open Rows (Draft)
                </button>
            </div>
        </div>

        <div class="excel-wrap mb-4">
            <table class="excel-table" id="gradingSheetTable">
                <thead>
                    <tr class="excel-row-letters">
                        <th class="excel-sticky-col">#</th>
                        <th class="excel-sticky-col-2">A</th>
                        <th>B</th>
                        <th>C</th>
                        <th>D</th>
                        <th>E</th>
                        <th>F</th>
                        <th>G</th>
                        <th>H</th>
                        <th>I</th>
                        <th>J</th>
                        <th>K</th>
                        <th>L</th>
                        <th>M</th>
                        <th>N</th>
                        <th>O</th>
                        <th>P</th>
                    </tr>
                    <tr class="excel-row-groups">
                        <th class="excel-sticky-col" style="background:#5c0f14;">Row</th>
                        <th class="excel-sticky-col-2" style="background:#5c0f14;">Student</th>
                        <th colspan="5" style="background:#88131a;">
                            <input type="text" name="components[mt_weight][label]" value="{{ $components['mt_weight']['label'] }}"
                                   {{ $isArchived ? 'disabled' : '' }} class="group-edit-label" title="Edit Midterm group title">
                            (<input type="number" step="0.01" min="0" max="100" name="components[mt_weight][weight]"
                                    id="w_mt_weight" value="{{ (float)$components['mt_weight']['weight'] }}"
                                    {{ $isArchived ? 'disabled' : '' }} class="group-edit-weight weight-input" oninput="onWeightChange()">% OF FINAL)
                        </th>
                        <th colspan="5" style="background:#991b1b;">
                            <input type="text" name="components[ft_weight][label]" value="{{ $components['ft_weight']['label'] }}"
                                   {{ $isArchived ? 'disabled' : '' }} class="group-edit-label" title="Edit Final Term group title">
                            (<input type="number" step="0.01" min="0" max="100" name="components[ft_weight][weight]"
                                    id="w_ft_weight" value="{{ (float)$components['ft_weight']['weight'] }}"
                                    {{ $isArchived ? 'disabled' : '' }} class="group-edit-weight weight-input" oninput="onWeightChange()">% OF FINAL)
                        </th>
                        <th colspan="5" style="background:#5c0f14;">Computed Result &amp; Workflow</th>
                    </tr>
                    <tr class="excel-row-cols">
                        <th class="excel-sticky-col excel-rownum">#</th>
                        <th class="excel-sticky-col-2">ID &amp; Name</th>
                        @foreach (['mt_exam', 'mt_quiz', 'mt_lab', 'mt_assign'] as $k)
                            <th>
                                <input type="text" name="components[{{ $k }}][label]" value="{{ $components[$k]['label'] }}"
                                       {{ $isArchived ? 'disabled' : '' }} class="header-edit-label" title="Edit column name"><br>
                                <span class="d-inline-flex align-items-center gap-1 mt-1">
                                    <input type="number" step="0.01" min="0" max="100" name="components[{{ $k }}][weight]"
                                           id="w_{{ $k }}" value="{{ (float)$components[$k]['weight'] }}"
                                           {{ $isArchived ? 'disabled' : '' }} class="header-edit-weight weight-input" oninput="onWeightChange()">
                                    <span class="text-muted fw-normal">%</span>
                                </span>
                            </th>
                        @endforeach
                        <th>MT Grade</th>
                        @foreach (['ft_exam', 'ft_quiz', 'ft_lab', 'ft_assign'] as $k)
                            <th>
                                <input type="text" name="components[{{ $k }}][label]" value="{{ $components[$k]['label'] }}"
                                       {{ $isArchived ? 'disabled' : '' }} class="header-edit-label" title="Edit column name"><br>
                                <span class="d-inline-flex align-items-center gap-1 mt-1">
                                    <input type="number" step="0.01" min="0" max="100" name="components[{{ $k }}][weight]"
                                           id="w_{{ $k }}" value="{{ (float)$components[$k]['weight'] }}"
                                           {{ $isArchived ? 'disabled' : '' }} class="header-edit-weight weight-input" oninput="onWeightChange()">
                                    <span class="text-muted fw-normal">%</span>
                                </span>
                            </th>
                        @endforeach
                        <th>FT Grade</th>
                        <th>Rating</th>
                        <th>GP</th>
                        <th>Remarks</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($sheetRows as $idx => $row)
                    @php
                        $s = $row['student'];
                        $g = $row['grade'];
                        $locked = $row['locked'];
                        $status = $g?->status ?? 'new';
                        $statusBadge = match ($status) {
                            'approved'  => 'bg-success',
                            'submitted' => 'bg-warning text-dark',
                            'rejected'  => 'bg-danger',
                            'draft'     => 'bg-secondary',
                            default     => 'bg-light text-muted border',
                        };
                    @endphp
                    <tr class="sheet-row" data-sid="{{ $s->id }}" data-locked="{{ $locked ? '1' : '0' }}">
                        <td class="excel-sticky-col excel-rownum">{{ $idx + 1 }}</td>
                        <td class="excel-sticky-col-2 excel-student-col">
                            <div class="fw-semibold text-dark text-truncate" style="max-width:195px;" title="{{ $s->last_name }}, {{ $s->first_name }}">
                                {{ $s->last_name }}, {{ $s->first_name }}
                            </div>
                            <div class="text-muted" style="font-size:0.70rem;">
                                {{ $s->student_id }} &middot; {{ $s->course }}
                            </div>
                            <input type="hidden" name="rows[{{ $s->id }}][mt_exams]" id="mt_exams_{{ $s->id }}" value='@json($row["mt_exams"])'>
                            <input type="hidden" name="rows[{{ $s->id }}][ft_exams]" id="ft_exams_{{ $s->id }}" value='@json($row["ft_exams"])'>
                            <input type="hidden" name="rows[{{ $s->id }}][mt_quizzes]" id="mt_quizzes_{{ $s->id }}" value='@json($row["mt_quizzes"])'>
                            <input type="hidden" name="rows[{{ $s->id }}][ft_quizzes]" id="ft_quizzes_{{ $s->id }}" value='@json($row["ft_quizzes"])'>
                            <input type="hidden" name="rows[{{ $s->id }}][mt_assigns]" id="mt_assigns_{{ $s->id }}" value='@json($row["mt_assigns"])'>
                            <input type="hidden" name="rows[{{ $s->id }}][ft_assigns]" id="ft_assigns_{{ $s->id }}" value='@json($row["ft_assigns"])'>
                        </td>

                        {{-- Midterm --}}
                        <td class="excel-cell">
                            <div class="excel-cell-btn">
                                <input type="number" step="0.01" min="0" max="100" data-col="0"
                                       id="mt_exam_{{ $s->id }}"
                                       name="rows[{{ $s->id }}][mt_exam]"
                                       value="{{ $row['mt_exam_pct'] !== null ? number_format((float)$row['mt_exam_pct'], 2, '.', '') : '' }}"
                                       placeholder="0-100" {{ $locked ? 'disabled' : '' }}
                                       class="excel-input calc-input" oninput="clearItemized({{ $s->id }}, 'mt', 'exams'); recalcRow({{ $s->id }})">
                                @if (!$locked)
                                    <button type="button" class="btn-item-edit" title="Enter MT Exam Score & Items"
                                            onclick="openItemsModal({{ $s->id }}, 'mt', 'exams', '{{ e($s->last_name . ', ' . $s->first_name) }}')">
                                        E<span class="ms-1" id="mt_e_cnt_{{ $s->id }}">{{ count($row['mt_exams']) ?: '' }}</span>
                                    </button>
                                @endif
                            </div>
                        </td>
                        <td class="excel-cell">
                            <div class="excel-cell-btn">
                                <input type="number" step="0.01" min="0" max="100" data-col="1"
                                       id="mt_quiz_pct_{{ $s->id }}"
                                       name="rows[{{ $s->id }}][mt_quiz_pct]"
                                       value="{{ $row['mt_quiz_pct'] !== null ? number_format((float)$row['mt_quiz_pct'], 2, '.', '') : '' }}"
                                       placeholder="0-100" {{ $locked ? 'disabled' : '' }}
                                       class="excel-input calc-input" oninput="clearItemized({{ $s->id }}, 'mt', 'quizzes'); recalcRow({{ $s->id }})">
                                @if (!$locked)
                                    <button type="button" class="btn-item-edit" title="Itemize MT Quizzes"
                                            onclick="openItemsModal({{ $s->id }}, 'mt', 'quizzes', '{{ e($s->last_name . ', ' . $s->first_name) }}')">
                                        Q<span class="ms-1" id="mt_q_cnt_{{ $s->id }}">{{ count($row['mt_quizzes']) ?: '' }}</span>
                                    </button>
                                @endif
                            </div>
                        </td>
                        <td class="excel-cell">
                            <input type="number" step="0.01" min="0" max="100" data-col="2"
                                   name="rows[{{ $s->id }}][mt_lab_project]"
                                   value="{{ $g ? number_format((float)$g->mt_lab_project, 2, '.', '') : '' }}"
                                   placeholder="0-100" {{ $locked ? 'disabled' : '' }}
                                   class="excel-input calc-input" oninput="recalcRow({{ $s->id }})">
                        </td>
                        <td class="excel-cell">
                            <div class="excel-cell-btn">
                                <input type="number" step="0.01" min="0" max="100" data-col="3"
                                       id="mt_assign_att_{{ $s->id }}"
                                       name="rows[{{ $s->id }}][mt_assign_att]"
                                       value="{{ $g ? number_format((float)$g->mt_assign_att, 2, '.', '') : '' }}"
                                       placeholder="0-100" {{ $locked ? 'disabled' : '' }}
                                       class="excel-input calc-input" oninput="clearItemized({{ $s->id }}, 'mt', 'assigns'); recalcRow({{ $s->id }})">
                                @if (!$locked)
                                    <button type="button" class="btn-item-edit" title="Itemize MT Assignments"
                                            onclick="openItemsModal({{ $s->id }}, 'mt', 'assigns', '{{ e($s->last_name . ', ' . $s->first_name) }}')">
                                        A<span class="ms-1" id="mt_a_cnt_{{ $s->id }}">{{ count($row['mt_assigns']) ?: '' }}</span>
                                    </button>
                                @endif
                            </div>
                        </td>
                        <td class="excel-computed" id="mt_grade_{{ $s->id }}">
                            {{ $g ? number_format((float)$g->mt_grade, 2) . '%' : '-' }}
                        </td>

                        {{-- Final Term --}}
                        <td class="excel-cell">
                            <div class="excel-cell-btn">
                                <input type="number" step="0.01" min="0" max="100" data-col="4"
                                       id="ft_exam_{{ $s->id }}"
                                       name="rows[{{ $s->id }}][ft_exam]"
                                       value="{{ $row['ft_exam_pct'] !== null ? number_format((float)$row['ft_exam_pct'], 2, '.', '') : '' }}"
                                       placeholder="0-100" {{ $locked ? 'disabled' : '' }}
                                       class="excel-input calc-input" oninput="clearItemized({{ $s->id }}, 'ft', 'exams'); recalcRow({{ $s->id }})">
                                @if (!$locked)
                                    <button type="button" class="btn-item-edit" title="Enter FT Exam Score & Items"
                                            onclick="openItemsModal({{ $s->id }}, 'ft', 'exams', '{{ e($s->last_name . ', ' . $s->first_name) }}')">
                                        E<span class="ms-1" id="ft_e_cnt_{{ $s->id }}">{{ count($row['ft_exams']) ?: '' }}</span>
                                    </button>
                                @endif
                            </div>
                        </td>
                        <td class="excel-cell">
                            <div class="excel-cell-btn">
                                <input type="number" step="0.01" min="0" max="100" data-col="5"
                                       id="ft_quiz_pct_{{ $s->id }}"
                                       name="rows[{{ $s->id }}][ft_quiz_pct]"
                                       value="{{ $row['ft_quiz_pct'] !== null ? number_format((float)$row['ft_quiz_pct'], 2, '.', '') : '' }}"
                                       placeholder="0-100" {{ $locked ? 'disabled' : '' }}
                                       class="excel-input calc-input" oninput="clearItemized({{ $s->id }}, 'ft', 'quizzes'); recalcRow({{ $s->id }})">
                                @if (!$locked)
                                    <button type="button" class="btn-item-edit" title="Itemize FT Quizzes"
                                            onclick="openItemsModal({{ $s->id }}, 'ft', 'quizzes', '{{ e($s->last_name . ', ' . $s->first_name) }}')">
                                        Q<span class="ms-1" id="ft_q_cnt_{{ $s->id }}">{{ count($row['ft_quizzes']) ?: '' }}</span>
                                    </button>
                                @endif
                            </div>
                        </td>
                        <td class="excel-cell">
                            <input type="number" step="0.01" min="0" max="100" data-col="6"
                                   name="rows[{{ $s->id }}][ft_lab_project]"
                                   value="{{ $g ? number_format((float)$g->ft_lab_project, 2, '.', '') : '' }}"
                                   placeholder="0-100" {{ $locked ? 'disabled' : '' }}
                                   class="excel-input calc-input" oninput="recalcRow({{ $s->id }})">
                        </td>
                        <td class="excel-cell">
                            <div class="excel-cell-btn">
                                <input type="number" step="0.01" min="0" max="100" data-col="7"
                                       id="ft_assign_att_{{ $s->id }}"
                                       name="rows[{{ $s->id }}][ft_assign_att]"
                                       value="{{ $g ? number_format((float)$g->ft_assign_att, 2, '.', '') : '' }}"
                                       placeholder="0-100" {{ $locked ? 'disabled' : '' }}
                                       class="excel-input calc-input" oninput="clearItemized({{ $s->id }}, 'ft', 'assigns'); recalcRow({{ $s->id }})">
                                @if (!$locked)
                                    <button type="button" class="btn-item-edit" title="Itemize FT Assignments"
                                            onclick="openItemsModal({{ $s->id }}, 'ft', 'assigns', '{{ e($s->last_name . ', ' . $s->first_name) }}')">
                                        A<span class="ms-1" id="ft_a_cnt_{{ $s->id }}">{{ count($row['ft_assigns']) ?: '' }}</span>
                                    </button>
                                @endif
                            </div>
                        </td>
                        <td class="excel-computed" id="ft_grade_{{ $s->id }}">
                            {{ $g ? number_format((float)$g->ft_grade, 2) . '%' : '-' }}
                        </td>

                        {{-- Summary & Actions --}}
                        <td class="excel-computed fw-bold" id="final_rating_{{ $s->id }}">
                            {{ $g ? number_format((float)$g->final_rating, 2) . '%' : '-' }}
                        </td>
                        <td class="excel-computed" id="grade_point_{{ $s->id }}">
                            {{ $g ? number_format((float)$g->grade_point, 2) : '-' }}
                        </td>
                        <td class="text-center px-2" id="remarks_cell_{{ $s->id }}">
                            @if ($g)
                                <span class="badge {{ $g->remarks === 'Passed' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                    {{ $g->remarks }}
                                </span>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td class="text-center px-2">
                            <span class="badge {{ $statusBadge }}">{{ ucfirst($status === 'new' ? 'Unsaved' : $status) }}</span>
                            @if ($g && $g->is_reopened)
                                <div><span class="badge bg-warning text-dark mt-1" style="font-size:0.65rem;">Re-opened</span></div>
                            @endif
                            @if ($g && $g->review_note)
                                <div class="text-danger" style="font-size:0.68rem;">{{ $g->review_note }}</div>
                            @endif
                        </td>
                        <td class="text-center px-2 text-nowrap">
                            @if (!$locked)
                                <button type="button" class="btn btn-sm btn-outline-crimson py-0 px-2" style="font-size:0.72rem;"
                                        onclick="submitSingleRow({{ $s->id }}, 'draft')">Save</button>
                                <button type="button" class="btn btn-sm btn-crimson py-0 px-2" style="font-size:0.72rem;"
                                        onclick="submitSingleRow({{ $s->id }}, 'submit')">Submit</button>
                                @if ($g && !$isArchived)
                                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1" style="font-size:0.72rem;"
                                            title="Delete record"
                                            onclick="deleteGradeRow({{ $g->id }})"><i class="bi bi-trash"></i></button>
                                @endif
                            @elseif ($g && $row['pending_edit'])
                                <span class="badge bg-warning text-dark" style="font-size:0.68rem;">Pending Perm</span>
                            @elseif ($g)
                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:0.72rem;"
                                        onclick="openSheetPermModal({{ $g->id }}, '{{ e($s->last_name . ', ' . $s->first_name . ' - ' . $selectedCourse->subject_code) }}')">
                                    <i class="bi bi-unlock me-1"></i>Ask Edit
                                </button>
                            @else
                                <span class="text-muted small"><i class="bi bi-lock-fill me-1"></i>Archived</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </form>

    {{-- Hidden Delete Grade Form --}}
    <form method="POST" id="deleteGradeForm" class="d-none">
        @csrf
        @method('DELETE')
        <input type="hidden" name="assignment_id" value="{{ $selectedCourse->id }}">
    </form>
@endif

{{-- Enrolled Students Roster (Subject-specific, hidden in focused single-student edit mode) --}}
@if (!$focusStudent && !$reopenedOnly)
<div class="card card-crimson overflow-hidden">
    <div class="card-header card-header-crimson d-flex justify-content-between align-items-center py-3 px-4">
        <span><i class="bi bi-people-fill me-2"></i>Students Enrolled in {{ $selectedCourse?->subject_code ?? 'Subject' }} ({{ $students->count() }})</span>
        @if ($selectedCourse && !$isArchived)
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-crimson btn-sm" data-bs-toggle="modal" data-bs-target="#enrollExistingModal">
                    <i class="bi bi-person-check-fill me-1"></i>Add Existing
                </button>
                <button type="button" class="btn btn-crimson btn-sm" data-bs-toggle="modal" data-bs-target="#studentModal" onclick="resetStudentModal()">
                    <i class="bi bi-plus-lg me-1"></i>New Student
                </button>
            </div>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light text-uppercase text-secondary" style="font-size:0.72rem;">
                <tr>
                    <th class="px-4 py-2">Student ID</th>
                    <th class="px-3 py-2">Name</th>
                    <th class="px-3 py-2">Course</th>
                    <th class="px-3 py-2">Year Level</th>
                    <th class="px-4 py-2 text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($students as $s)
                <tr>
                    <td class="px-4 py-2 fw-semibold">{{ $s->student_id }}</td>
                    <td class="px-3 py-2">{{ $s->last_name }}, {{ $s->first_name }}</td>
                    <td class="px-3 py-2">{{ $s->course }}</td>
                    <td class="px-3 py-2">{{ $s->year_level }}</td>
                    <td class="px-4 py-2 text-end">
                        <button type="button" class="btn btn-sm btn-link text-crimson text-decoration-none py-0"
                                onclick='editStudentModal(@json($s))'>Edit</button>
                        @if (!$isArchived && $selectedCourse)
                            <form method="POST" action="{{ route('faculty.students.unenroll', $s->id) }}" class="d-inline"
                                  onsubmit="return confirm('Remove this student from {{ $selectedCourse->subject_code }}?');">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="assignment_id" value="{{ $selectedCourse->id }}">
                                <button type="submit" class="btn btn-sm btn-link text-danger text-decoration-none py-0">Remove from Subject</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">No students enrolled in this subject yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- Add Existing Student to Subject Modal --}}
@if ($selectedCourse && !$isArchived)
<div class="modal fade" id="enrollExistingModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="{{ route('faculty.students.enroll') }}">
                @csrf
                <input type="hidden" name="assignment_id" value="{{ $selectedCourse->id }}">
                <div class="modal-header text-white" style="background:#991b1b;">
                    <h5 class="modal-title fw-semibold">Enroll Existing Student in {{ $selectedCourse->subject_code }}</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @if ($availableStudents->isEmpty())
                        <p class="small text-muted mb-0">All registered students are already enrolled in this subject. Use "New Student" to register someone new.</p>
                    @else
                        <label class="form-label small fw-semibold text-uppercase">Select Student</label>
                        <select name="student_id" required class="form-select">
                            <option value="">-- Choose Student --</option>
                            @foreach ($availableStudents as $as)
                                <option value="{{ $as->id }}">{{ $as->student_id }} &ndash; {{ $as->last_name }}, {{ $as->first_name }} ({{ $as->course }})</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    @if ($availableStudents->isNotEmpty())
                        <button type="submit" class="btn btn-crimson">Enroll in Subject</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Ask Permission to Edit Modal --}}
<div class="modal fade" id="sheetPermModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" id="sheetPermForm">
                @csrf
                <div class="modal-header text-white" style="background:#991b1b;">
                    <h5 class="modal-title fw-semibold">Request Permission to Edit Grade</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body vstack gap-3">
                    <div class="small text-muted">
                        This grade is locked or archived. Send a request to the <strong>Dean and Administrator</strong> to unlock it for editing:
                    </div>
                    <div class="fw-semibold text-crimson" id="sheetPermTarget"></div>
                    <textarea name="reason" rows="3" required placeholder="Reason for grade edit / student complaint reference" class="form-control"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-crimson">Send Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Enroll / Edit Student Modal --}}
<div class="modal fade" id="studentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="{{ route('faculty.students.save') }}">
                @csrf
                <input type="hidden" name="assignment_id" value="{{ $selectedCourse?->id }}">
                <input type="hidden" name="id" id="stu_pk" value="">
                <div class="modal-header text-white" style="background:#991b1b;">
                    <h5 class="modal-title fw-semibold" id="studentModalTitle">Enroll Student</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body vstack gap-3">
                    <div>
                        <label class="form-label small fw-semibold text-uppercase">Student ID</label>
                        <input type="text" name="student_id" id="stu_id_input" placeholder="e.g. 2024-00101" required class="form-control">
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-uppercase">First Name</label>
                            <input type="text" name="first_name" id="stu_fn_input" required class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-uppercase">Last Name</label>
                            <input type="text" name="last_name" id="stu_ln_input" required class="form-control">
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-uppercase">Course / Program</label>
                            <input type="text" name="course" id="stu_course_input" placeholder="BSCS" required class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-uppercase">Year Level</label>
                            <select name="year_level" id="stu_year_input" class="form-select">
                                <option>1st Year</option>
                                <option>2nd Year</option>
                                <option>3rd Year</option>
                                <option>4th Year</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-crimson" id="studentModalBtn">Enroll Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Itemized Quizzes / Assignments Modal --}}
<div class="modal fade" id="itemsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header text-white" style="background:#991b1b;">
                <h5 class="modal-title fw-semibold" id="itemsModalTitle">Itemized Scores</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small text-muted" id="itemsModalStudent"></span>
                    <button type="button" class="btn btn-sm btn-outline-crimson" id="itemsModalAddBtn" onclick="addModalItemRow()">+ Add Row</button>
                </div>
                <div id="itemsModalRows" class="vstack gap-2"></div>
            </div>
            <div class="modal-footer justify-content-between">
                <span class="small fw-semibold text-crimson" id="itemsModalAvg">Average: 0.00%</span>
                <div>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-crimson" onclick="applyItemsModal()">Apply to Cell</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const PASSING_PERCENT = 60.00;
const PASSING_GP = 3.00;

function clamp100(v) {
    const n = parseFloat(v);
    if (isNaN(n)) return 0;
    return Math.min(100, Math.max(0, n));
}

function gradePoint(r) {
    const scale = [
        [97.50, 1.00], [94.00, 1.25], [90.00, 1.50], [85.00, 1.75],
        [80.00, 2.00], [75.00, 2.25], [70.00, 2.50], [65.00, 2.75], [60.00, 3.00],
    ];
    for (const [min, gp] of scale) {
        if (r >= min) return gp;
    }
    return 5.00;
}

function getWeights() {
    const num = (id, def) => {
        const v = parseFloat(document.getElementById(id)?.value);
        return isNaN(v) ? def : Math.min(100, Math.max(0, v));
    };
    return {
        mt_weight: num('w_mt_weight', 40),
        ft_weight: num('w_ft_weight', 60),
        mt_exam:   num('w_mt_exam', 40),
        mt_quiz:   num('w_mt_quiz', 15),
        mt_lab:    num('w_mt_lab', 40),
        mt_assign: num('w_mt_assign', 5),
        ft_exam:   num('w_ft_exam', 40),
        ft_quiz:   num('w_ft_quiz', 15),
        ft_lab:    num('w_ft_lab', 40),
        ft_assign: num('w_ft_assign', 5),
    };
}

function updateWeightBadges() {
    const w = getWeights();
    const termSum = Number((w.mt_weight + w.ft_weight).toFixed(2));
    const mtSum = Number((w.mt_exam + w.mt_quiz + w.mt_lab + w.mt_assign).toFixed(2));
    const ftSum = Number((w.ft_exam + w.ft_quiz + w.ft_lab + w.ft_assign).toFixed(2));

    const setBadge = (id, label, val) => {
        const el = document.getElementById(id);
        if (!el) return;
        const ok = Math.abs(val - 100) <= 0.05;
        el.className = 'badge ' + (ok ? 'bg-success-subtle text-success' : 'bg-danger text-white');
        el.textContent = `${label}: ${val}%`;
    };
    setBadge('sumTermBadge', 'Terms', termSum);
    setBadge('sumMtBadge', 'MT', mtSum);
    setBadge('sumFtBadge', 'FT', ftSum);

    const fb = document.getElementById('formulaBarText');
    if (fb) {
        fb.innerHTML = `<strong class="text-crimson"><i class="bi bi-calculator me-1"></i>fx:</strong> `
            + `MT (${w.mt_exam}/${w.mt_quiz}/${w.mt_lab}/${w.mt_assign}) &times; ${w.mt_weight}% + `
            + `FT (${w.ft_exam}/${w.ft_quiz}/${w.ft_lab}/${w.ft_assign}) &times; ${w.ft_weight}%`;
    }
}

function onWeightChange() {
    updateWeightBadges();
    document.querySelectorAll('.sheet-row').forEach(r => {
        if (r.dataset.locked !== '1') {
            recalcRow(r.dataset.sid);
        }
    });
}

function recalcRow(sid) {
    const row = document.querySelector(`.sheet-row[data-sid="${sid}"]`);
    if (!row) return;

    const w = getWeights();
    const val = (name) => clamp100(row.querySelector(`[name="rows[${sid}][${name}]"]`)?.value ?? 0);
    const mtGrade = Number((
        val('mt_exam') * (w.mt_exam / 100) +
        val('mt_quiz_pct') * (w.mt_quiz / 100) +
        val('mt_lab_project') * (w.mt_lab / 100) +
        val('mt_assign_att') * (w.mt_assign / 100)
    ).toFixed(2));
    const ftGrade = Number((
        val('ft_exam') * (w.ft_exam / 100) +
        val('ft_quiz_pct') * (w.ft_quiz / 100) +
        val('ft_lab_project') * (w.ft_lab / 100) +
        val('ft_assign_att') * (w.ft_assign / 100)
    ).toFixed(2));
    const finalRating = Number((mtGrade * (w.mt_weight / 100) + ftGrade * (w.ft_weight / 100)).toFixed(2));
    const gp = gradePoint(finalRating);
    const passed = finalRating >= PASSING_PERCENT && gp <= PASSING_GP;

    document.getElementById(`mt_grade_${sid}`).textContent = mtGrade.toFixed(2) + '%';
    document.getElementById(`ft_grade_${sid}`).textContent = ftGrade.toFixed(2) + '%';
    document.getElementById(`final_rating_${sid}`).textContent = finalRating.toFixed(2) + '%';
    document.getElementById(`grade_point_${sid}`).textContent = gp.toFixed(2);
    document.getElementById(`remarks_cell_${sid}`).innerHTML = passed
        ? '<span class="badge bg-success-subtle text-success">Passed</span>'
        : '<span class="badge bg-danger-subtle text-danger">Failed</span>';
}

updateWeightBadges();

function prepareBatchSave() {
    document.getElementById('singleStudentId').value = '';
    document.getElementById('rowMode').value = 'draft';
}

function submitSingleRow(sid, mode) {
    document.getElementById('singleStudentId').value = sid;
    document.getElementById('rowMode').value = mode;
    document.getElementById('excelSheetForm').submit();
}

function deleteGradeRow(gid) {
    if (!confirm('Delete this draft grade record?')) return;
    const form = document.getElementById('deleteGradeForm');
    form.action = `{{ url('/faculty/grades') }}/${gid}`;
    form.submit();
}

function clearItemized(sid, term, kind) {
    document.getElementById(`${term}_${kind}_${sid}`).value = '[]';
    const badgeChar = kind === 'exams' ? 'e' : (kind === 'quizzes' ? 'q' : 'a');
    const el = document.getElementById(`${term}_${badgeChar}_cnt_${sid}`);
    if (el) el.textContent = '';
}

let modalCtx = { sid: null, term: 'mt', kind: 'quizzes' };
const itemsBsModal = new bootstrap.Modal(document.getElementById('itemsModal'));
const studentBsModal = new bootstrap.Modal(document.getElementById('studentModal'));
const sheetPermBsModal = new bootstrap.Modal(document.getElementById('sheetPermModal'));

function openSheetPermModal(gradeId, label) {
    document.getElementById('sheetPermTarget').textContent = label;
    document.getElementById('sheetPermForm').action = `{{ url('/faculty/grades') }}/${gradeId}/request-edit`;
    sheetPermBsModal.show();
}

function openItemsModal(sid, term, kind, studentName) {
    modalCtx = { sid, term, kind };
    const w = getWeights();
    const titleLabel = kind === 'exams'
        ? `Major Exam (${term === 'mt' ? w.mt_exam : w.ft_exam}%)`
        : (kind === 'quizzes'
            ? `Quizzes (${term === 'mt' ? w.mt_quiz : w.ft_quiz}%)`
            : `Assignments / Att (${term === 'mt' ? w.mt_assign : w.ft_assign}%)`);
    document.getElementById('itemsModalTitle').textContent = `${term.toUpperCase()} ${titleLabel}`;
    document.getElementById('itemsModalStudent').textContent = studentName;
    document.getElementById('itemsModalAddBtn').classList.toggle('d-none', kind === 'exams');

    let items = [];
    try {
        items = JSON.parse(document.getElementById(`${term}_${kind}_${sid}`).value || '[]');
    } catch (e) { items = []; }

    const box = document.getElementById('itemsModalRows');
    box.innerHTML = '';
    if (items.length === 0) {
        addModalItemRow();
    } else if (kind === 'exams') {
        addModalItemRow(items[0]);
    } else {
        items.forEach(item => addModalItemRow(item));
    }
    updateModalAvg();
    itemsBsModal.show();
}

function addModalItemRow(item = null) {
    const box = document.getElementById('itemsModalRows');
    const idx = box.children.length + 1;
    const isExam = modalCtx.kind === 'exams';
    const usesItems = modalCtx.kind === 'quizzes' || isExam;
    const defaultName = isExam
        ? `${modalCtx.term.toUpperCase()} Major Exam`
        : `${modalCtx.term.toUpperCase()} ${modalCtx.kind === 'quizzes' ? 'Quiz' : 'Assign'} ${idx}`;
    const removeBtn = isExam
        ? ''
        : `<button type="button" class="btn btn-sm btn-outline-danger" onclick="this.parentElement.remove(); updateModalAvg();">&times;</button>`;
    const div = document.createElement('div');
    div.className = 'd-flex gap-2 align-items-center item-modal-row';
    div.innerHTML = usesItems
        ? `<input type="text" class="form-control form-control-sm item-name" value="${(item?.name ?? defaultName).replace(/"/g, '&quot;')}">
           <input type="number" step="0.01" min="0" class="form-control form-control-sm item-score" style="width:95px" placeholder="Score" value="${item?.score ?? ''}" oninput="updateModalAvg()">
           <input type="number" step="0.01" min="1" class="form-control form-control-sm item-total" style="width:95px" placeholder="Items" value="${item?.total ?? 100}" oninput="updateModalAvg()">
           ${removeBtn}`
        : `<input type="text" class="form-control form-control-sm item-name" value="${(item?.name ?? defaultName).replace(/"/g, '&quot;')}">
           <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm item-score" style="width:120px" placeholder="Score %" value="${item?.score ?? ''}" oninput="updateModalAvg()">
           ${removeBtn}`;
    box.appendChild(div);
}

function updateModalAvg() {
    const rows = document.querySelectorAll('#itemsModalRows .item-modal-row');
    const usesItems = modalCtx.kind === 'quizzes' || modalCtx.kind === 'exams';
    let sum = 0, count = 0;
    rows.forEach(r => {
        const s = r.querySelector('.item-score')?.value;
        if (s === '' || s === undefined) return;
        if (usesItems) {
            const t = Math.max(1, parseFloat(r.querySelector('.item-total')?.value || 100));
            sum += clamp100((parseFloat(s) / t) * 100);
        } else {
            sum += clamp100(s);
        }
        count++;
    });
    const avg = count ? (sum / count) : 0;
    const prefix = modalCtx.kind === 'exams' ? 'Percentage' : 'Average';
    document.getElementById('itemsModalAvg').textContent = `${prefix}: ${avg.toFixed(2)}%`;
    return avg;
}

function applyItemsModal() {
    const { sid, term, kind } = modalCtx;
    const usesItems = kind === 'quizzes' || kind === 'exams';
    const rows = document.querySelectorAll('#itemsModalRows .item-modal-row');
    const data = [];
    rows.forEach((r, idx) => {
        const s = r.querySelector('.item-score')?.value;
        if (s === '' || s === undefined) return;
        const name = r.querySelector('.item-name')?.value?.trim() || `${term.toUpperCase()} Item ${idx + 1}`;
        if (usesItems) {
            const total = Math.max(1, parseFloat(r.querySelector('.item-total')?.value || 100));
            data.push({ name, score: Math.min(total, Math.max(0, parseFloat(s))), total });
        } else {
            data.push({ name, score: clamp100(s) });
        }
    });

    const avg = updateModalAvg();
    document.getElementById(`${term}_${kind}_${sid}`).value = JSON.stringify(data);
    const cellId = kind === 'exams'
        ? `${term}_exam_${sid}`
        : (kind === 'quizzes' ? `${term}_quiz_pct_${sid}` : `${term}_assign_att_${sid}`);
    document.getElementById(cellId).value = data.length ? avg.toFixed(2) : '';

    const badgeChar = kind === 'exams' ? 'e' : (kind === 'quizzes' ? 'q' : 'a');
    const el = document.getElementById(`${term}_${badgeChar}_cnt_${sid}`);
    if (el) el.textContent = data.length || '';

    recalcRow(sid);
    itemsBsModal.hide();
}

function resetStudentModal() {
    document.getElementById('studentModalTitle').textContent = 'Enroll Student';
    document.getElementById('studentModalBtn').textContent = 'Enroll Student';
    document.getElementById('stu_pk').value = '';
    document.getElementById('stu_id_input').value = '';
    document.getElementById('stu_fn_input').value = '';
    document.getElementById('stu_ln_input').value = '';
    document.getElementById('stu_course_input').value = '';
    document.getElementById('stu_year_input').value = '1st Year';
}

function editStudentModal(s) {
    document.getElementById('studentModalTitle').textContent = 'Edit Student';
    document.getElementById('studentModalBtn').textContent = 'Update Student';
    document.getElementById('stu_pk').value = s.id;
    document.getElementById('stu_id_input').value = s.student_id;
    document.getElementById('stu_fn_input').value = s.first_name;
    document.getElementById('stu_ln_input').value = s.last_name;
    document.getElementById('stu_course_input').value = s.course;
    document.getElementById('stu_year_input').value = s.year_level;
    studentBsModal.show();
}

// Excel-like Enter / ArrowUp / ArrowDown navigation across grid rows
document.getElementById('gradingSheetTable')?.addEventListener('keydown', function (e) {
    const input = e.target;
    if (!input.classList?.contains('calc-input')) return;
    const col = input.dataset.col;
    const rows = Array.from(document.querySelectorAll('.sheet-row'));
    const curRow = input.closest('.sheet-row');
    const idx = rows.indexOf(curRow);

    if (e.key === 'Enter' || e.key === 'ArrowDown') {
        e.preventDefault();
        for (let i = idx + 1; i < rows.length; i++) {
            const next = rows[i].querySelector(`.calc-input[data-col="${col}"]:not(:disabled)`);
            if (next) { next.focus(); next.select(); break; }
        }
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        for (let i = idx - 1; i >= 0; i--) {
            const prev = rows[i].querySelector(`.calc-input[data-col="${col}"]:not(:disabled)`);
            if (prev) { prev.focus(); prev.select(); break; }
        }
    }
});
</script>
@endpush
