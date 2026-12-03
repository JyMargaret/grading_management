<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') | Grading Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --crimson-950: #5c0f14;
            --crimson-900: #7f1d1d;
            --crimson-800: #991b1b;
            --crimson-700: #b91c1c;
            --crimson-600: #dc143c;
            --crimson-100: #fee2e2;
            --crimson-50:  #fff5f5;
            --crimson-border: #f1cfd4;
        }
        * { font-family: 'Poppins', sans-serif; }
        body {
            background-color: var(--crimson-50);
            color: #2b1114;
            min-height: 100vh;
            font-size: 0.92rem;
        }
        .navbar-crimson {
            background: linear-gradient(90deg, var(--crimson-950) 0%, var(--crimson-800) 55%, var(--crimson-700) 100%);
            border-bottom: 2px solid rgba(255, 255, 255, 0.12);
        }
        .navbar-crimson .nav-link {
            color: rgba(255, 255, 255, 0.85);
            font-weight: 500;
            border-radius: 0.5rem;
            padding: 0.45rem 0.9rem;
            transition: all 0.15s ease;
        }
        .navbar-crimson .nav-link:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.14);
        }
        .navbar-crimson .nav-link.active {
            color: #fff;
            background: rgba(255, 255, 255, 0.22);
            font-weight: 600;
        }
        .card-crimson {
            background: #fff;
            border: 1px solid var(--crimson-border);
            border-radius: 1rem;
            box-shadow: 0 4px 16px rgba(127, 29, 29, 0.05);
        }
        .card-header-crimson {
            background: linear-gradient(90deg, #fffafa, #fff1f2);
            border-bottom: 1px solid var(--crimson-border);
            font-weight: 600;
            color: var(--crimson-900);
        }
        .btn-crimson {
            background-color: var(--crimson-800);
            border-color: var(--crimson-800);
            color: #fff;
            font-weight: 500;
        }
        .btn-crimson:hover, .btn-crimson:focus {
            background-color: var(--crimson-900);
            border-color: var(--crimson-900);
            color: #fff;
        }
        .btn-outline-crimson {
            border-color: var(--crimson-700);
            color: var(--crimson-800);
            font-weight: 500;
        }
        .btn-outline-crimson:hover {
            background-color: var(--crimson-800);
            border-color: var(--crimson-800);
            color: #fff;
        }
        .text-crimson { color: var(--crimson-800) !important; }
        .bg-crimson-subtle { background-color: var(--crimson-100) !important; color: var(--crimson-900) !important; }
        .form-control:focus, .form-select:focus {
            border-color: var(--crimson-600);
            box-shadow: 0 0 0 0.2rem rgba(220, 20, 60, 0.16);
        }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
    @stack('styles')
</head>
<body>
@php
    $user = auth()->user();
    $role = $user?->role ?? '';
    $nav = match ($role) {
        'admin'   => [
            ['route' => 'admin.dashboard', 'label' => 'Settings & Users'],
            ['route' => 'admin.archive', 'label' => 'Archive'],
        ],
        'dean'    => [['route' => 'dean.dashboard', 'label' => 'Approvals & Analytics']],
        'faculty' => [
            ['route' => 'faculty.dashboard', 'label' => 'My Courses'],
            ['route' => 'faculty.grade_entry', 'label' => 'Excel Grading Sheet'],
            ['route' => 'faculty.archive', 'label' => 'Archive'],
        ],
        'student' => [['route' => 'student.dashboard', 'label' => 'My Grades']],
        default   => [],
    };
@endphp

<nav class="navbar navbar-expand-lg navbar-dark navbar-crimson shadow-sm no-print">
    <div class="container-fluid px-3 px-lg-4">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="{{ $user ? route($user->homeRoute()) : route('login') }}">
            <span class="bg-white text-crimson rounded-3 d-inline-flex align-items-center justify-content-center fw-bold" style="width:34px;height:34px;">G</span>
            <span>Grading Management</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-1 ms-lg-3">
                @foreach ($nav as $item)
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs($item['route']) ? 'active' : '' }}" href="{{ route($item['route']) }}">
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
            @if ($user)
                <div class="d-flex align-items-center gap-3 text-white small">
                    <span>
                        {{ $user->full_name }}
                        <span class="badge bg-white bg-opacity-25 text-white ms-1 fw-medium">{{ \App\Models\User::ROLE_LABELS[$role] ?? $role }}</span>
                    </span>
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-light px-3">Logout</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</nav>

<main class="container-fluid px-3 px-lg-4 py-4">
    @if (session('ok'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm border-0" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('ok') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (session('err'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('err') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @yield('content')
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
