<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in | Grading Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body { min-height: 100vh; background-color: #fff5f5; }
        .hero-crimson {
            background: linear-gradient(145deg, #4c090e 0%, #88131a 50%, #b91c1c 100%);
        }
        .btn-crimson {
            background-color: #991b1b;
            border-color: #991b1b;
            color: #fff;
            font-weight: 600;
        }
        .btn-crimson:hover { background-color: #7f1d1d; border-color: #7f1d1d; color: #fff; }
        .form-control:focus {
            border-color: #dc143c;
            box-shadow: 0 0 0 0.2rem rgba(220, 20, 60, 0.18);
        }
    </style>
</head>
<body>
<div class="container-fluid min-vh-100 p-0">
    <div class="row g-0 min-vh-100">
        <div class="col-lg-6 hero-crimson text-white p-4 p-md-5 d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-white text-danger rounded-3 d-flex align-items-center justify-content-center fw-bold" style="width:42px;height:42px;font-size:1.2rem;">G</div>
                <span class="fw-semibold fs-5">Grading Management System</span>
            </div>

            <div class="py-5 my-auto" style="max-width:520px;">
                <h1 class="display-6 fw-bold lh-sm">Compute grades accurately.<br>Excel-ready records.</h1>
                <p class="mt-3 text-white-50">
                    Enroll students, manage Midterm and Final Term sheets in an interactive Excel-style grading grid,
                    and compute ratings using the Philippine college scale with a <strong>60% (3.00)</strong> passing grade.
                </p>
                <ul class="list-unstyled mt-4 small vstack gap-2">
                    <li><span class="text-warning fw-bold me-2">&#10003;</span><strong>Administrator</strong> &ndash; accounts, academic periods, course assignments, audit logs</li>
                    <li><span class="text-warning fw-bold me-2">&#10003;</span><strong>Dean</strong> &ndash; grade approvals, appeals, analytics</li>
                    <li><span class="text-warning fw-bold me-2">&#10003;</span><strong>Faculty</strong> &ndash; Excel-style grading sheet, export &amp; submission</li>
                    <li><span class="text-warning fw-bold me-2">&#10003;</span><strong>Student</strong> &ndash; view grades, GPA, and submit inquiries</li>
                </ul>

                <div class="mt-4 p-3 rounded-3 border border-white border-opacity-25 bg-black bg-opacity-25 small">
                    <div><strong>Term:</strong> Exam 40% | Quizzes 15% | Lab/Project 40% | Assign 5%</div>
                    <div><strong>Final Rating:</strong> (Midterm &times; 40%) + (Final Term &times; 60%) &middot; Passing: 60% (3.00)</div>
                </div>
            </div>

            <div class="small text-white-50">&copy; {{ date('Y') }} Grading Management System</div>
        </div>

        <div class="col-lg-6 d-flex align-items-center justify-content-center p-4 p-md-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 w-100" style="max-width:400px; border:1px solid #f1cfd4 !important;">
                <div class="card-body">
                    <h2 class="h4 fw-bold text-dark mb-1">Welcome back</h2>
                    <p class="text-muted small mb-4">Sign in to manage student grades.</p>

                    @if ($errors->any())
                        <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
                    @endif

                    <form method="POST" action="{{ route('login.attempt') }}" class="vstack gap-3">
                        @csrf
                        <div>
                            <label for="username" class="form-label small fw-semibold text-uppercase text-secondary">Username</label>
                            <input id="username" type="text" name="username" value="{{ old('username') }}" required autofocus class="form-control">
                        </div>

                        <div>
                            <label for="password" class="form-label small fw-semibold text-uppercase text-secondary">Password</label>
                            <div class="input-group">
                                <input id="password" type="password" name="password" required class="form-control">
                                <button type="button" class="btn btn-outline-secondary small" id="pwBtn" onclick="togglePw()">Show</button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-crimson py-2 mt-2 w-100">Sign in</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function togglePw() {
    const i = document.getElementById('password');
    const b = document.getElementById('pwBtn');
    const show = i.type === 'password';
    i.type = show ? 'text' : 'password';
    b.textContent = show ? 'Hide' : 'Show';
}
</script>
</body>
</html>
