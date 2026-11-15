<?php
require_once __DIR__ . '/auth.php';

function page_start(string $title): void {
    $role = $_SESSION['role'] ?? '';
    $nav = [
        'admin'   => [BASE_URL . '/admin/index.php' => 'Users & Periods'],
        'dean'    => [BASE_URL . '/dean/index.php' => 'Approvals & Analytics'],
        'faculty' => [BASE_URL . '/faculty/index.php' => 'My Courses',
                      BASE_URL . '/faculty/grade_entry.php' => 'Grade Entry'],
        'student' => [BASE_URL . '/student/index.php' => 'My Grades'],
    ][$role] ?? [];
    $cur = $_SERVER['SCRIPT_NAME'];
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?> | Grading Management System</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>@media print{.no-print{display:none!important}body{background:#fff!important}}</style>
</head>
<body class="bg-slate-100 text-slate-800 font-sans">
<header class="bg-slate-900 text-white no-print">
  <div class="max-w-7xl mx-auto px-6 py-3 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-6">
      <span class="font-semibold">Grading Management System</span>
      <nav class="flex gap-1 text-sm">
        <?php foreach ($nav as $href => $label): ?>
          <a href="<?= e($href) ?>" class="px-3 py-1.5 rounded-lg <?= $cur === $href ? 'bg-slate-700' : 'text-slate-300 hover:bg-slate-800' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
      </nav>
    </div>
    <div class="text-sm flex items-center gap-3">
      <span class="text-slate-300"><?= e($_SESSION['full_name'] ?? '') ?>
        <span class="ml-1 text-xs bg-slate-700 rounded-full px-2 py-0.5"><?= e(ROLE_LABELS[$role] ?? '') ?></span></span>
      <a href="<?= e(BASE_URL) ?>/logout.php" class="text-blue-300 hover:underline">Logout</a>
    </div>
  </div>
</header>
<main class="max-w-7xl mx-auto p-6 md:p-8 space-y-6">
<?php foreach (pull_flashes() as [$m, $t]): ?>
  <div class="p-4 rounded-xl text-sm font-medium border <?= $t === 'err' ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-blue-50 border-blue-200 text-blue-800' ?>"><?= e($m) ?></div>
<?php endforeach; ?>
<?php
}
function page_end(): void { echo "</main></body></html>"; }