<?php
require_once __DIR__ . '/../includes/layout.php';
require_role('student');

$sfk = $pdo->prepare("SELECT student_fk FROM users WHERE id=?"); $sfk->execute([$_SESSION['user_id']]); $sfk = (int)$sfk->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $gid = (int)$_POST['grade_id']; $type = $_POST['type'] === 'correction' ? 'correction' : 'inquiry'; $msg = trim($_POST['message'] ?? '');
    $own = $pdo->prepare("SELECT id FROM grades WHERE id=? AND student_id=? AND status='approved'"); $own->execute([$gid, $sfk]);
    if (!$own->fetchColumn() || $msg === '') flash('Pick one of your grades and write a message.', 'err');
    else {
        $pdo->prepare("INSERT INTO grade_requests (grade_id, student_id, type, message) VALUES (?,?,?,?)")->execute([$gid, $sfk, $type, $msg]);
        audit($pdo, 'request.create', "grade #$gid ($type)"); flash('Your request was sent to the Dean.');
    }
    header('Location: index.php'); exit;
}

$stu = $pdo->prepare("SELECT * FROM students WHERE id=?"); $stu->execute([$sfk]); $stu = $stu->fetch();
$rows = $pdo->prepare("SELECT g.*, CASE WHEN p.id IS NULL THEN 'Unassigned period' ELSE CONCAT(p.school_year,' - ',p.semester,' Sem') END AS period
    FROM grades g LEFT JOIN academic_periods p ON p.id=g.period_id
    WHERE g.student_id=? AND g.status='approved' ORDER BY p.school_year, p.semester, g.subject_code");
$rows->execute([$sfk]); $rows = $rows->fetchAll();
$byPeriod = []; foreach ($rows as $r) $byPeriod[$r['period']][] = $r;
$gpa = fn($list) => $list ? number_format(array_sum(array_column($list, 'grade_point')) / count($list), 2) : '-';

$reqs = $pdo->prepare("SELECT r.*, g.subject_code FROM grade_requests r JOIN grades g ON g.id=r.grade_id WHERE r.student_id=? ORDER BY r.id DESC");
$reqs->execute([$sfk]); $reqs = $reqs->fetchAll();

page_start('My Grades');
?>
<div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 flex flex-wrap justify-between items-center gap-3">
  <div><h1 class="text-xl font-bold"><?= e($stu ? $stu['first_name'] . ' ' . $stu['last_name'] : $_SESSION['full_name']) ?></h1>
    <p class="text-sm text-slate-500"><?= e($stu['student_id'] ?? '') ?> &middot; <?= e($stu['course'] ?? '') ?> &middot; <?= e($stu['year_level'] ?? '') ?></p></div>
  <div class="text-right"><div class="text-xs text-slate-500 uppercase">Cumulative GPA (simple average)</div><div class="text-2xl font-bold"><?= $gpa($rows) ?></div>
    <button onclick="window.print()" class="no-print mt-1 text-xs text-blue-600 hover:underline">Print unofficial transcript</button></div>
</div>

<?php foreach ($byPeriod as $period => $list): ?>
<div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
  <div class="p-4 border-b flex justify-between"><h2 class="font-bold"><?= e($period) ?></h2><span class="text-sm text-slate-500">Semester GPA: <b><?= $gpa($list) ?></b></span></div>
  <table class="w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-600"><tr><th class="px-4 py-2">Subject</th><th class="px-4 py-2 text-center">Midterm</th><th class="px-4 py-2 text-center">Final Term</th><th class="px-4 py-2 text-center">Rating</th><th class="px-4 py-2 text-center">GP</th><th class="px-4 py-2 text-center">Remarks</th></tr></thead>
  <tbody class="divide-y">
  <?php foreach ($list as $g): ?><tr><td class="px-4 py-2"><b><?= e($g['subject_code']) ?></b> <span class="text-slate-400"><?= e($g['subject_title']) ?></span></td>
    <td class="px-4 py-2 text-center"><?= number_format($g['mt_grade'], 2) ?></td><td class="px-4 py-2 text-center"><?= number_format($g['ft_grade'], 2) ?></td>
    <td class="px-4 py-2 text-center font-bold"><?= number_format($g['final_rating'], 2) ?>%</td><td class="px-4 py-2 text-center font-mono"><?= number_format($g['grade_point'], 2) ?></td>
    <td class="px-4 py-2 text-center <?= $g['remarks'] === 'Passed' ? 'text-emerald-600' : 'text-rose-600' ?> font-semibold"><?= e($g['remarks']) ?></td></tr><?php endforeach; ?>
  </tbody></table>
</div>
<?php endforeach; if (!$rows) echo '<div class="bg-white p-6 rounded-2xl border text-sm text-slate-400">No approved grades yet. Grades appear here after the Dean approves them.</div>'; ?>

<?php if ($rows): ?>
<div class="no-print grid grid-cols-1 lg:grid-cols-2 gap-6">
  <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
    <h2 class="text-lg font-bold mb-3">Grade Inquiry / Correction Request</h2>
    <form method="POST" class="space-y-3"><?= csrf_field() ?>
      <select name="grade_id" required class="w-full px-3 py-2 border rounded-lg text-sm"><?php foreach ($rows as $g): ?><option value="<?= $g['id'] ?>"><?= e($g['subject_code'] . ' - ' . number_format($g['final_rating'], 2) . '%') ?></option><?php endforeach; ?></select>
      <select name="type" class="w-full px-3 py-2 border rounded-lg text-sm"><option value="inquiry">Inquiry (I have a question)</option><option value="correction">Correction (I believe there is an error)</option></select>
      <textarea name="message" rows="3" required placeholder="Explain your concern" class="w-full px-3 py-2 border rounded-lg text-sm"></textarea>
      <button class="w-full bg-slate-900 hover:bg-slate-800 text-white py-2.5 rounded-lg text-sm font-medium">Send request</button>
    </form>
  </div>
  <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
    <h2 class="text-lg font-bold mb-3">My Requests</h2>
    <ul class="divide-y text-sm">
    <?php foreach ($reqs as $r): ?><li class="py-2"><b><?= e($r['subject_code']) ?></b> &middot; <?= e($r['type']) ?> &middot; <span class="font-semibold"><?= e(ucfirst($r['status'])) ?></span>
      <?php if ($r['response']): ?><div class="text-xs text-slate-500">Response: <?= e($r['response']) ?></div><?php endif; ?></li><?php endforeach;
    if (!$reqs) echo '<li class="py-2 text-slate-400">No requests yet.</li>'; ?>
    </ul>
  </div>
</div>
<?php endif; ?>
<?php page_end();