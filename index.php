<?php
require_once __DIR__ . '/includes/auth.php';

// Already signed in -> go to the page for the user's role
if (!empty($_SESSION['user_id']) && isset(ROLE_HOME[$_SESSION['role'] ?? ''])) {
    header('Location: ' . ROLE_HOME[$_SESSION['role']]);
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        $error = 'Session expired. Please try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        $stmt = $pdo->prepare("SELECT id, username, full_name, role, password_hash, is_active FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            if (!$user['is_active']) {
                $error = 'This account has been deactivated. Contact the Administrator.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role']      = $user['role'];
                audit($pdo, 'auth.login', $user['username']);
                header('Location: ' . ROLE_HOME[$user['role']]);
                exit;
            }
        } else {
            $_SESSION['user_id'] = null;
            audit($pdo, 'auth.login_failed', $username);
            usleep(700000); // slow down password guessing
            $error = 'Invalid username or password.';
        }
    }
}
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in | Grading Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 font-sans">
<div class="min-h-screen grid grid-cols-1 lg:grid-cols-2">

    <!-- Landing / hero side -->
    <section class="bg-slate-900 text-white p-8 md:p-14 flex flex-col justify-between">
        <div class="flex items-center gap-3">
            <div class="h-10 w-10 rounded-xl bg-blue-600 flex items-center justify-center font-bold">G</div>
            <span class="font-semibold tracking-tight">Grading Management System</span>
        </div>

        <div class="py-12 lg:py-0 max-w-lg">
            <h1 class="text-3xl md:text-4xl font-bold tracking-tight leading-tight">
                Compute grades accurately.<br>Keep records organized.
            </h1>
            <p class="mt-4 text-slate-300 text-sm md:text-base">
                Enroll students, record quizzes, exams, and projects, and let the system compute
                Midterm and Final Term ratings with the Philippine college grade point scale.
            </p>

            <ul class="mt-8 space-y-3 text-sm">
                <li class="flex gap-3"><span class="text-blue-400">&#10003;</span> <b>Administrator</b> &ndash; accounts, academic periods, audit logs</li>
                <li class="flex gap-3"><span class="text-blue-400">&#10003;</span> <b>Dean</b> &ndash; grade approvals, appeals, analytics</li>
                <li class="flex gap-3"><span class="text-blue-400">&#10003;</span> <b>Faculty</b> &ndash; grade entry and computation</li>
                <li class="flex gap-3"><span class="text-blue-400">&#10003;</span> <b>Student</b> &ndash; view grades, GPA, and send inquiries</li>
            </ul>

            <div class="mt-8 inline-block text-xs bg-slate-800 border border-slate-700 rounded-lg p-3 font-mono text-slate-300">
                <div>Term: Exam 40% | Quizzes 15% | Lab/Project 40% | Assign 5%</div>
                <div>Rating: (Midterm &times; 40%) + (Final Term &times; 60%)</div>
            </div>
        </div>

        <p class="text-xs text-slate-500">&copy; <?= date('Y') ?> Grading Management System</p>
    </section>

    <!-- Login side -->
    <section class="flex items-center justify-center p-6 md:p-10">
        <div class="w-full max-w-sm bg-white p-8 rounded-2xl shadow-sm border border-slate-200">
            <h2 class="text-xl font-bold text-slate-900">Welcome back</h2>
            <p class="text-sm text-slate-500 mt-1">Sign in to manage student grades.</p>

            <?php if ($error): ?>
                <div class="mt-5 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="mt-6 space-y-4" autocomplete="on">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

                <div>
                    <label for="username" class="block text-xs font-bold text-slate-600 uppercase mb-1">Username</label>
                    <input id="username" type="text" name="username" value="<?= htmlspecialchars($username) ?>"
                           required autofocus
                           class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-600 uppercase mb-1">Password</label>
                    <div class="relative">
                        <input id="password" type="password" name="password" required
                               class="w-full px-3 py-2 pr-16 border rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <button type="button" onclick="togglePw()" id="pwBtn"
                                class="absolute right-2 top-1/2 -translate-y-1/2 text-xs text-blue-600 hover:underline">Show</button>
                    </div>
                </div>

                <button type="submit"
                        class="w-full bg-slate-900 hover:bg-slate-800 text-white font-medium py-2.5 rounded-lg text-sm transition">
                    Sign in
                </button>
            </form>
        </div>
    </section>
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