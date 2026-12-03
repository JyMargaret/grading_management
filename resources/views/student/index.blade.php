@extends('layouts.app')

@section('title', 'My Grades')

@section('content')
@php
    $calcGpa = fn ($list) => $list->count()
        ? number_format($list->avg(fn ($g) => (float)$g->grade_point), 2)
        : '-';
@endphp

<div class="vstack gap-4">
    <div class="card card-crimson p-4 d-flex flex-row flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1 class="h4 fw-bold text-crimson mb-1">
                {{ $student ? "{$student->first_name} {$student->last_name}" : auth()->user()->full_name }}
            </h1>
            <p class="text-muted small mb-0">
                {{ $student?->student_id ?? '' }} &middot; {{ $student?->course ?? '' }} &middot; {{ $student?->year_level ?? '' }}
            </p>
        </div>
        <div class="text-end">
            <div class="text-uppercase text-muted" style="font-size:0.72rem;">Cumulative GPA (Simple Average)</div>
            <div class="h3 fw-bold text-crimson mb-1">{{ $calcGpa($rows) }}</div>
            <button onclick="window.print()" class="no-print btn btn-sm btn-outline-crimson">
                <i class="bi bi-printer-fill me-1"></i>Print unofficial transcript
            </button>
        </div>
    </div>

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
                            <th class="px-4 py-2 text-center">Remarks</th>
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
                            <td class="px-4 py-2 text-center">
                                <span class="badge {{ $g->remarks === 'Passed' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ $g->remarks }}</span>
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
@endsection
