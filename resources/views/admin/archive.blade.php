@extends('layouts.app')

@section('title', 'Admin Archive Explorer')

@section('content')
    @include('partials.archive_explorer', ['mode' => 'admin'])
@endsection
