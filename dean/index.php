<?php
require_once __DIR__ . '/../includes/layout.php';
require_role('dean');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = $_POST['action'] ?? ''; $note = trim($_POST['note'] ?? ''); $me = (int)$_SESSION['user_id'];
    if ($a === 'review_grade') {
        $id = (int)$_POST['id']; $dec = $_POST['decision'] === 'approve' ? 'approved' : 'rejected';
        if ($dec === 'rejected' && $note === '') { flash('Please add a note when rejecting a grade sheet.', 'err'); }
        else {
            $st = $pdo->prepare("UPDATE grades SET status=?, reviewed_by=?, reviewed_at=NOW(), review_note=? WHERE id=? AND status='submitted'");
            $st->execute([$dec, $me, $note ?: null, $id]);
            audit($pdo, "grade.$dec", "grade #$id"); flash("Grade sheet $dec.");
        }
    } elseif ($a === 'resolve_request') {
        $id = (int)$_POST['id']; $dec = $_POST['decision'] === 'approve' ? 'approved' : 'rejected';
        $r = $pdo->prepare("SELECT * FROM grade_requests WHERE id=? AND status='pending'"); $r->execute([$id]); $req = $r->fetch();
        if ($req) {
            $pdo->prepare("UPDATE grade_requests SET status=?, response=?, resolved_by=?, resolved_at=NOW() WHERE id=?")->execute([$dec, $note ?: null, $me, $id]);
            // Approved correction: send the grade back to the instructor for editing and re-submission.
            if ($dec === 'approved' && $req['type'] === 'correction')
                $pdo->prepare("UPDATE grades SET status='draft' WHERE id=?")->execute([$req['grade_id']]);
            audit($pdo, "request.$dec", "request #$id"); flash("Request $dec.");
        }
    }
    header('Location: index.php'); exit;
}

$sheets = $pdo->query("SELECT g.*, s.first_name, s.last_name, s.student_id AS sno, u.full_name AS faculty, CONCAT(p.school_year,' ',p.semester) AS period
    FROM grades g JOIN students s ON s.id=g.student_id LEFT JOIN users u ON u.id=g.faculty_id LEFT JOIN academic_periods p ON p.id=g.period_id
    WHERE g.status='submitted' ORDER BY g.id")->fetchAll();
$reqs = $pdo->query("SELECT r.*, s.first_name, s.last_name, g.subject_code, g.final_rating FROM grade_requests r
    JOIN students s ON s.id=r.student_id JOIN grades g ON g.id=r.grade_id WHERE r.status='pending' ORDER BY r.id")->fetchAll();
$stats = $pdo->query("SELECT subject_code, COUNT(*) n, ROUND(AVG(final_rating),2) avg, SUM(CASE WHEN remarks='Passed' THEN 1 ELSE 0 END) passed
    FROM grades WHERE status='approved' GROUP BY subject_code ORDER BY subject_code")->fetchAll();

page_start('Dean');
$btn = 'text-xs font-semibold px-3 py-1.5 rounded-lg text-white';
?>
<div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
  <div class="p-6 border-b"><h2 class="text-lg font-bold">Grade Sheets Awaiting Approval (<?= count($sheets) ?>)</h2></div>
  <div class="divide-y">
  <?php foreach ($sheets as $g): ?>
    <form method="POST" class="p-4 flex flex-wrap items-center gap-3 text-sm"><?= csrf_field() ?><input type="hidden" name="action" value="review_grade"><input type="hidden" name="id" value="<?= $g['id'] ?>">
      <div class="flex-1 min-w-[220px]"><div class="font-medium"><?= e($g['last_name'] . ', ' . $g['first_name']) ?> <span class="font-mono text-xs text-slate-400"><?= e($g['sno']) ?></span></div>
        <div class="text-xs text-slate-500"><?= e($g['subject_code']) ?> &middot; <?= e($g['faculty'] ?? '-') ?> &middot; <?= e($g['period'] ?? '-') ?></div></div>
      <div class="text-center"><div class="font-bold"><?= number_format($g['final_rating'], 2) ?>%</div><div class="text-xs text-slate-400">GP <?= number_format($g['grade_point'], 2) ?></div></div>
      <input name="note" placeholder="Note (required to reject)" class="px-3 py-1.5 border rounded-lg text-xs w-52">
      <button name="decision" value="approve" class="<?= $btn ?> bg-emerald-600 hover:bg-emerald-700">Approve</button>
      <button name="decision" value="reject" class="<?= $btn ?> bg-rose-600 hover:bg-rose-700">Reject</button>
    </form>
  <?php endforeach; if (!$sheets) echo '<p class="p-6 text-sm text-slate-400">Nothing waiting for approval.</p>'; ?>
  </div>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
  <div class="p-6 border-b"><h2 class="text-lg font-bold">Grade Change Requests / Appeals (<?= count($reqs) ?>)</h2></div>
  <div class="divide-y">
  <?php foreach ($reqs as $r): ?>
    <form method="POST" class="p-4 space-y-2 text-sm"><?= csrf_field() ?><input type="hidden" name="action" value="resolve_request"><input type="hidden" name="id" value="<?= $r['id'] ?>">
      <div><span class="font-medium"><?= e($r['last_name'] . ', ' . $r['first_name']) ?></span> &middot; <?= e($r['subject_code']) ?> (<?= number_format($r['final_rating'], 2) ?>%) &middot;
        <span class="text-xs uppercase font-semibold <?= $r['type'] === 'correction' ? 'text-amber-700' : 'text-blue-700' ?>"><?= e($r['type']) ?></span></div>
      <p class="bg-slate-50 border rounded-lg p-3 text-slate-600"><?= nl2br(e($r['message'])) ?></p>
      <div class="flex flex-wrap gap-2"><input name="note" placeholder="Response to student" class="flex-1 min-w-[200px] px-3 py-1.5 border rounded-lg text-xs">
        <button name="decision" value="approve" class="<?= $btn ?> bg-emerald-600 hover:bg-emerald-700">Approve</button>
        <button name="decision" value="reject" class="<?= $btn ?> bg-rose-600 hover:bg-rose-700">Reject</button></div>
      <p class="text-xs text-slate-400">Approving a correction returns the grade to the instructor as a draft.</p>
    </form>
  <?php endforeach; if (!$reqs) echo '<p class="p-6 text-sm text-slate-400">No pending requests.</p>'; ?>
  </div>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
  <div class="p-6 border-b"><h2 class="text-lg font-bold">Analytics (approved grades)</h2></div>
  <table class="w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-600"><tr><th class="px-6 py-3">Subject</th><th class="px-6 py-3">Records</th><th class="px-6 py-3">Average</th><th class="px-6 py-3">Pass rate</th></tr></thead>
  <tbody class="divide-y">
  <?php foreach ($stats as $s): ?><tr><td class="px-6 py-3 font-medium"><?= e($s['subject_code']) ?></td><td class="px-6 py-3"><?= $s['n'] ?></td><td class="px-6 py-3"><?= $s['avg'] ?>%</td><td class="px-6 py-3"><?= round($s['passed'] / $s['n'] * 100) ?>%</td></tr><?php endforeach;
  if (!$stats) echo '<tr><td colspan="4" class="px-6 py-6 text-slate-400">No approved grades yet.</td></tr>'; ?>
  </tbody></table>
</div>
<?php page_end();