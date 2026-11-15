<?php
require_once __DIR__ . '/../includes/layout.php';
require_role('faculty');
$me = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'submit_grade') {
        $id = (int)$_POST['id'];
        $st = $pdo->prepare("UPDATE grades SET status='submitted' WHERE id=? AND faculty_id=? AND status IN ('draft','rejected')");
        $st->execute([$id, $me]);
        if ($st->rowCount()) { audit($pdo, 'grade.submit', "grade #$id"); flash('Grade submitted to the Dean for approval.'); }
    }
    header('Location: index.php'); exit;
}

$courses = $pdo->prepare("SELECT ca.*, CONCAT(p.school_year,' ',p.semester) AS period FROM course_assignments ca
    JOIN academic_periods p ON p.id=ca.period_id WHERE ca.faculty_id=? AND p.is_current=1 ORDER BY ca.subject_code");
$courses->execute([$me]); $courses = $courses->fetchAll();

$grades = $pdo->prepare("SELECT g.*, s.first_name, s.last_name FROM grades g JOIN students s ON s.id=g.student_id
    WHERE g.faculty_id=? ORDER BY g.id DESC");
$grades->execute([$me]); $grades = $grades->fetchAll();

$badge = ['draft' => 'bg-slate-100 text-slate-700', 'submitted' => 'bg-amber-100 text-amber-800',
          'approved' => 'bg-emerald-100 text-emerald-800', 'rejected' => 'bg-rose-100 text-rose-800'];
page_start('Faculty');
?>
<div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
  <div class="flex justify-between items-center mb-3"><h2 class="text-lg font-bold">My Assigned Courses (current period)</h2>
    <a href="grade_entry.php" class="text-sm bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">Open Grade Entry</a></div>
  <ul class="text-sm divide-y">
  <?php foreach ($courses as $c): ?><li class="py-2"><span class="font-mono font-medium"><?= e($c['subject_code']) ?></span> &ndash; <?= e($c['subject_title']) ?> <span class="text-slate-400">(<?= e($c['period']) ?>)</span></li><?php endforeach;
  if (!$courses) echo '<li class="py-2 text-slate-400">No courses assigned for the current period. Ask the Administrator.</li>'; ?>
  </ul>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
  <div class="p-6 border-b"><h2 class="text-lg font-bold">My Grade Sheets</h2></div>
  <table class="w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-600"><tr>
    <th class="px-4 py-3">Student</th><th class="px-4 py-3">Subject</th><th class="px-4 py-3 text-center">Rating</th><th class="px-4 py-3 text-center">Status</th><th class="px-4 py-3 text-right">Action</th></tr></thead>
  <tbody class="divide-y">
  <?php foreach ($grades as $g): ?>
    <tr><td class="px-4 py-3"><?= e($g['last_name'] . ', ' . $g['first_name']) ?></td><td class="px-4 py-3"><?= e($g['subject_code']) ?></td>
      <td class="px-4 py-3 text-center font-semibold"><?= number_format($g['final_rating'], 2) ?>%</td>
      <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full text-[11px] font-semibold <?= $badge[$g['status']] ?>"><?= e(ucfirst($g['status'])) ?></span>
        <?php if ($g['status'] === 'rejected' && $g['review_note']): ?><div class="text-xs text-rose-600 mt-1">Dean: <?= e($g['review_note']) ?></div><?php endif; ?></td>
      <td class="px-4 py-3 text-right"><?php if (in_array($g['status'], ['draft', 'rejected'])): ?>
        <form method="POST" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="submit_grade"><input type="hidden" name="id" value="<?= $g['id'] ?>">
          <button class="text-xs font-semibold text-blue-600 hover:underline">Submit for approval</button></form><?php else: ?><span class="text-xs text-slate-400">Locked</span><?php endif; ?></td></tr>
  <?php endforeach; if (!$grades) echo '<tr><td colspan="5" class="px-6 py-6 text-slate-400">No grade sheets yet.</td></tr>'; ?>
  </tbody></table>
</div>
<?php page_end();