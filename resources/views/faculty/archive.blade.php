@extends('layouts.app')

@section('title', 'Archived Files')

@section('content')
    @include('partials.archive_explorer', ['mode' => 'faculty'])
@endsection

@push('scripts')
<script>
const archivePermModalEl = document.getElementById('archivePermModal');
if (archivePermModalEl) {
    const archivePermModal = new bootstrap.Modal(archivePermModalEl);
    window.openArchivePermModal = function (gradeId, label) {
        document.getElementById('archivePermTarget').textContent = label;
        document.getElementById('archivePermForm').action = `{{ url('/faculty/grades') }}/${gradeId}/request-edit`;
        archivePermModal.show();
    };
}
</script>
@endpush
