<?php
require_once __DIR__ . '/../includes/layout.php';
require_role('faculty');
$me = (int)$_SESSION['user_id'];

/* ---------- helpers ---------- */
function clamp100($v): float { return min(100, max(0, (float)$v)); }

// Average percentage of items. With $totals: score/total*100 each; without: scores are already percentages.
function avg_pct(array $scores, ?array $totals = null): float {
    $sum = 0.0; $n = 0;
    foreach ($scores as $i => $s) {
        if ($totals !== null) $sum += clamp100(((float)$s / max(1, (float)($totals[$i] ?? 1))) * 100);
        else                  $sum += clamp100($s);
        $n++;
    }
    return $n ? $sum / $n : 0.0;
}
// Term grade: Exam 40% + Quizzes 15% + Lab/Project 40% + Assignments/Attendance 5%
function term_grade(float $exam, float $quiz, float $lab, float $assign): float {
    return round($exam * 0.40 + $quiz * 0.15 + $lab * 0.40 + $assign * 0.05, 2);
}
// Philippine college grade point scale
function grade_point(float $r): float {
    foreach ([[97, 1.00], [94, 1.25], [91, 1.50], [88, 1.75], [85, 2.00],
              [82, 2.25], [79, 2.50], [76, 2.75], [75, 3.00]] as [$min, $gp])
        if ($r >= $min) return $gp;
    return 5.00;
}
function quiz_row(string $t, string $name = '', $score = '', $total = ''): string {
    $n = e($t);
    return '<div class="flex gap-2 items-center">'
      . '<input type="text" name="' . $n . '_quiz_name[]" value="' . e($name) . '" class="flex-1 px-2.5 py-1.5 border rounded text-xs">'
      . '<input type="number" step="0.01" min="0" name="' . $n . '_quiz_score[]" value="' . e($score) . '" placeholder="Score" required class="w-24 px-2.5 py-1.5 border rounded text-xs">'
      . '<input type="number" step="0.01" min="1" name="' . $n . '_quiz_total[]" value="' . e($total) . '" placeholder="Items" required class="w-24 px-2.5 py-1.5 border rounded text-xs">'
      . '<button type="button" onclick="this.parentElement.remove()" class="text-rose-500 font-bold px-2 text-sm">&times;</button></div>';
}
function assign_row(string $t, string $name = '', $score = ''): string {
    $n = e($t);
    return '<div class="flex gap-2 items-center">'
      . '<input type="text" name="' . $n . '_assign_name[]" value="' . e($name) . '" class="flex-1 px-2.5 py-1.5 border rounded text-xs">'
      . '<input type="number" step="0.01" min="0" max="100" name="' . $n . '_assign_score[]" value="' . e($score) . '" placeholder="Score (%)" required class="w-32 px-2.5 py-1.5 border rounded text-xs">'
      . '<button type="button" onclick="this.parentElement.remove()" class="text-rose-500 font-bold px-2 text-sm">&times;</button></div>';
}

/* ---------- my assigned courses (current period) ---------- */
$st = $pdo->prepare("SELECT ca.* FROM course_assignments ca JOIN academic_periods p ON p.id = ca.period_id
                     WHERE ca.faculty_id = ? AND p.is_current = 1 ORDER BY ca.subject_code");
$st->execute([$me]);
$courses = $st->fetchAll();

/* ---------- POST actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    try {
        /* ----- students ----- */
        if ($action === 'save_student') {
            $sid = trim($_POST['student_id'] ?? ''); $fn = trim($_POST['first_name'] ?? '');
            $ln = trim($_POST['last_name'] ?? '');   $co = trim($_POST['course'] ?? '');
            $yl = $_POST['year_level'] ?? '';
            if ($sid === '' || $fn === '' || $ln === '' || $co === '') throw new Exception('Please fill in all student fields.');
            if (!empty($_POST['id'])) {
                $pdo->prepare("UPDATE students SET student_id=?, first_name=?, last_name=?, course=?, year_level=? WHERE id=?")
                    ->execute([$sid, $fn, $ln, $co, $yl, (int)$_POST['id']]);
                audit($pdo, 'student.update', $sid); flash('Student updated successfully!');
            } else {
                $pdo->prepare("INSERT INTO students (student_id, first_name, last_name, course, year_level) VALUES (?,?,?,?,?)")
                    ->execute([$sid, $fn, $ln, $co, $yl]);
                audit($pdo, 'student.create', $sid); flash('Student registered successfully!');
            }
        } elseif ($action === 'delete_student') {
            $id = (int)$_POST['id'];
            $c = $pdo->prepare("SELECT COUNT(*) FROM grades WHERE student_id = ?"); $c->execute([$id]);
            if ($c->fetchColumn() > 0) throw new Exception('This student already has grade records and cannot be deleted.');
            $pdo->prepare("DELETE FROM students WHERE id = ?")->execute([$id]);
            audit($pdo, 'student.delete', "student #$id"); flash('Student deleted.');

        /* ----- grades ----- */
        } elseif ($action === 'save_grade') {
            $gid = (int)($_POST['grade_id'] ?? 0);
            $student_fk = (int)($_POST['student_fk'] ?? 0);

            $q = $pdo->prepare("SELECT * FROM course_assignments WHERE id = ? AND faculty_id = ?");
            $q->execute([(int)($_POST['assignment_id'] ?? 0), $me]);
            $asg = $q->fetch();
            if (!$asg) throw new Exception('Choose one of your assigned courses.');

            $q = $pdo->prepare("SELECT 1 FROM students WHERE id = ?"); $q->execute([$student_fk]);
            if (!$q->fetchColumn()) throw new Exception('Choose a valid student.');

            // Collect and compute both terms
            $T = [];
            foreach (['mt', 'ft'] as $t) {
                $qs = (array)($_POST[$t . '_quiz_score'] ?? []); $qt = (array)($_POST[$t . '_quiz_total'] ?? []);
                $as = (array)($_POST[$t . '_assign_score'] ?? []);
                $T[$t] = [
                    'exam' => clamp100($_POST[$t . '_exam'] ?? 0), 'lab' => clamp100($_POST[$t . '_lab_project'] ?? 0),
                    'qs' => $qs, 'qt' => $qt, 'qn' => (array)($_POST[$t . '_quiz_name'] ?? []),
                    'as' => $as, 'an' => (array)($_POST[$t . '_assign_name'] ?? []),
                    'quiz' => avg_pct($qs, $qt), 'assign' => avg_pct($as),
                ];
                $T[$t]['grade'] = term_grade($T[$t]['exam'], $T[$t]['quiz'], $T[$t]['lab'], $T[$t]['assign']);
            }
            $final   = round($T['mt']['grade'] * 0.40 + $T['ft']['grade'] * 0.60, 2);   // 40% Midterm + 60% Final Term
            $gp      = grade_point($final);
            $remarks = $final >= 75 ? 'Passed' : 'Failed';

            $pdo->beginTransaction();
            if ($gid) {
                $c = $pdo->prepare("SELECT status FROM grades WHERE id = ? AND faculty_id = ? FOR UPDATE");
                $c->execute([$gid, $me]); $cur = $c->fetchColumn();
                if (!in_array($cur, ['draft', 'rejected'], true)) throw new Exception('This grade sheet is locked (submitted or approved).');
                $pdo->prepare("UPDATE grades SET student_id=?, period_id=?, subject_code=?, subject_title=?,
                        mt_exam=?, mt_lab_project=?, mt_assign_att=?, mt_grade=?,
                        ft_exam=?, ft_lab_project=?, ft_assign_att=?, ft_grade=?,
                        final_rating=?, grade_point=?, remarks=?, status='draft', review_note=NULL
                        WHERE id=? AND faculty_id=?")
                    ->execute([$student_fk, $asg['period_id'], $asg['subject_code'], $asg['subject_title'],
                        $T['mt']['exam'], $T['mt']['lab'], $T['mt']['assign'], $T['mt']['grade'],
                        $T['ft']['exam'], $T['ft']['lab'], $T['ft']['assign'], $T['ft']['grade'],
                        $final, $gp, $remarks, $gid, $me]);
                $pdo->prepare("DELETE FROM grade_quizzes WHERE grade_id = ?")->execute([$gid]);
                $pdo->prepare("DELETE FROM grade_assignments WHERE grade_id = ?")->execute([$gid]);
                $msg = 'Grades updated successfully!';
            } else {
                $d = $pdo->prepare("SELECT 1 FROM grades WHERE student_id=? AND subject_code=? AND period_id=?");
                $d->execute([$student_fk, $asg['subject_code'], $asg['period_id']]);
                if ($d->fetchColumn()) throw new Exception('This student already has a grade sheet for that course. Edit the existing one instead.');
                $ins = $pdo->prepare("INSERT INTO grades (student_id, faculty_id, period_id, subject_code, subject_title,
                        mt_exam, mt_lab_project, mt_assign_att, mt_grade,
                        ft_exam, ft_lab_project, ft_assign_att, ft_grade,
                        final_rating, grade_point, remarks, status)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'draft') RETURNING id");
                $ins->execute([$student_fk, $me, $asg['period_id'], $asg['subject_code'], $asg['subject_title'],
                        $T['mt']['exam'], $T['mt']['lab'], $T['mt']['assign'], $T['mt']['grade'],
                        $T['ft']['exam'], $T['ft']['lab'], $T['ft']['assign'], $T['ft']['grade'],
                        $final, $gp, $remarks]);
                $gid = (int)$ins->fetchColumn();
                $msg = 'Grades recorded as a draft. Submit it for approval when ready.';
            }

            $qi = $pdo->prepare("INSERT INTO grade_quizzes (grade_id, term, quiz_name, score, total) VALUES (?,?,?,?,?)");
            $ai = $pdo->prepare("INSERT INTO grade_assignments (grade_id, term, item_name, score) VALUES (?,?,?,?)");
            foreach (['mt', 'ft'] as $t) {
                $TT = strtoupper($t);
                foreach ($T[$t]['qs'] as $i => $score) {
                    $total = max(1, (float)($T[$t]['qt'][$i] ?? 1));
                    $name = trim($T[$t]['qn'][$i] ?? '') ?: "$TT Quiz " . ($i + 1);
                    $qi->execute([$gid, $TT, $name, min($total, max(0, (float)$score)), $total]);
                }
                foreach ($T[$t]['as'] as $i => $score) {
                    $name = trim($T[$t]['an'][$i] ?? '') ?: "$TT Assign " . ($i + 1);
                    $ai->execute([$gid, $TT, $name, clamp100($score)]);
                }
            }
            $pdo->commit();
            audit($pdo, 'grade.save', "grade #$gid");
            flash($msg);

        } elseif ($action === 'delete_grade') {
            $st = $pdo->prepare("DELETE FROM grades WHERE id = ? AND faculty_id = ? AND status IN ('draft','rejected')");
            $st->execute([(int)$_POST['id'], $me]);
            if ($st->rowCount()) { audit($pdo, 'grade.delete', 'grade #' . (int)$_POST['id']); flash('Grade record deleted.'); }
            else flash('Only draft or rejected grade sheets can be deleted.', 'err');

        } elseif ($action === 'submit_grade') {
            $st = $pdo->prepare("UPDATE grades SET status='submitted' WHERE id=? AND faculty_id=? AND status IN ('draft','rejected')");
            $st->execute([(int)$_POST['id'], $me]);
            if ($st->rowCount()) { audit($pdo, 'grade.submit', 'grade #' . (int)$_POST['id']); flash('Submitted to the Dean for approval.'); }
        }
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $dup = $ex instanceof PDOException && (string)$ex->getCode() === '23505';
        flash($dup ? 'That Student ID already exists.' : $ex->getMessage(), 'err');
    }
    header('Location: grade_entry.php'); exit;
}

/* ---------- edit mode (GET) ---------- */
$edit_student = null; $edit_grade = null;
$items = ['mt' => ['q' => [], 'a' => []], 'ft' => ['q' => [], 'a' => []]];

if (isset($_GET['edit_student'])) {
    $q = $pdo->prepare("SELECT * FROM students WHERE id = ?"); $q->execute([(int)$_GET['edit_student']]);
    $edit_student = $q->fetch() ?: null;
}
if (isset($_GET['edit_grade'])) {
    $q = $pdo->prepare("SELECT * FROM grades WHERE id = ? AND faculty_id = ?"); $q->execute([(int)$_GET['edit_grade'], $me]);
    $g = $q->fetch();
    if (!$g) flash('Grade record not found.', 'err');
    elseif (!in_array($g['status'], ['draft', 'rejected'], true)) flash('This grade sheet is locked (submitted or approved).', 'err');
    else {
        $edit_grade = $g;
        $q = $pdo->prepare("SELECT * FROM grade_quizzes WHERE grade_id = ? ORDER BY id"); $q->execute([$g['id']]);
        foreach ($q->fetchAll() as $r) $items[strtolower($r['term'])]['q'][] = $r;
        $q = $pdo->prepare("SELECT * FROM grade_assignments WHERE grade_id = ? ORDER BY id"); $q->execute([$g['id']]);
        foreach ($q->fetchAll() as $r) $items[strtolower($r['term'])]['a'][] = $r;
    }
}

/* ---------- lists ---------- */
$students = $pdo->query("SELECT * FROM students ORDER BY last_name, first_name")->fetchAll();
$st = $pdo->prepare("SELECT g.*, s.student_id AS student_num, s.first_name, s.last_name
                     FROM grades g JOIN students s ON s.id = g.student_id
                     WHERE g.faculty_id = ? ORDER BY g.id DESC");
$st->execute([$me]);
$grades = $st->fetchAll();

$badge = ['draft' => 'bg-slate-100 text-slate-700', 'submitted' => 'bg-amber-100 text-amber-800',
          'approved' => 'bg-emerald-100 text-emerald-800', 'rejected' => 'bg-rose-100 text-rose-800'];
$terms = [
    'mt' => ['Midterm', '40%', 'bg-amber-50/60 border-amber-200', 'text-amber-900', 'border-amber-200', 'MT Quizzes / Reporting', 'Midterm'],
    'ft' => ['Final Term', '60%', 'bg-indigo-50/60 border-indigo-200', 'text-indigo-900', 'border-indigo-200', 'FT Quizzes / Reporting', 'Final'],
];
$in  = 'w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none';
$lb  = 'block text-xs font-bold text-slate-600 uppercase mb-1';
$selAsg = null;
if ($edit_grade) foreach ($courses as $c) if ($c['subject_code'] === $edit_grade['subject_code']) $selAsg = $c['id'];

page_start('Grade Entry');
?>
<div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 text-xs text-slate-600 font-mono">
  Term grade: Exam 40% | Quizzes 15% | Lab/Project 40% | Assign/Att 5% &nbsp;&middot;&nbsp; Final rating: (Midterm &times; 40%) + (Final Term &times; 60%)
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

  <!-- Student enrollment -->
  <div class="lg:col-span-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-200 h-fit">
    <h2 class="text-lg font-bold mb-4 flex justify-between items-center">
      <span><?= $edit_student ? 'Edit Student' : 'Enroll Student' ?></span>
      <?php if ($edit_student): ?><a href="grade_entry.php" class="text-xs text-blue-600 hover:underline">Cancel</a><?php endif; ?>
    </h2>
    <form method="POST" class="space-y-3"><?= csrf_field() ?>
      <input type="hidden" name="action" value="save_student">
      <?php if ($edit_student): ?><input type="hidden" name="id" value="<?= (int)$edit_student['id'] ?>"><?php endif; ?>
      <div><label class="<?= $lb ?>">Student ID</label>
        <input name="student_id" value="<?= e($edit_student['student_id'] ?? '') ?>" placeholder="e.g. 2024-00101" required class="<?= $in ?>"></div>
      <div class="grid grid-cols-2 gap-2">
        <div><label class="<?= $lb ?>">First Name</label><input name="first_name" value="<?= e($edit_student['first_name'] ?? '') ?>" required class="<?= $in ?>"></div>
        <div><label class="<?= $lb ?>">Last Name</label><input name="last_name" value="<?= e($edit_student['last_name'] ?? '') ?>" required class="<?= $in ?>"></div>
      </div>
      <div class="grid grid-cols-2 gap-2">
        <div><label class="<?= $lb ?>">Course / Program</label><input name="course" value="<?= e($edit_student['course'] ?? '') ?>" placeholder="BSCS" required class="<?= $in ?>"></div>
        <div><label class="<?= $lb ?>">Year Level</label>
          <select name="year_level" class="<?= $in ?>"><?php foreach (['1st Year', '2nd Year', '3rd Year', '4th Year'] as $yr): ?>
            <option <?= ($edit_student['year_level'] ?? '') === $yr ? 'selected' : '' ?>><?= $yr ?></option><?php endforeach; ?></select></div>
      </div>
      <button class="w-full mt-2 bg-slate-900 hover:bg-slate-800 text-white font-medium py-2.5 rounded-lg text-sm"><?= $edit_student ? 'Update Student Record' : 'Enroll Student' ?></button>
    </form>
    <p class="mt-3 text-xs text-slate-400">To give a student a login, ask the Administrator to create a Student account using this Student ID.</p>
  </div>

  <!-- Grade computation form -->
  <div class="lg:col-span-8 bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
    <h2 class="text-lg font-bold mb-4 flex justify-between items-center">
      <span><?= $edit_grade ? 'Edit Grade Record (ID #' . (int)$edit_grade['id'] . ')' : 'Grade Computation Entry' ?></span>
      <?php if ($edit_grade): ?><a href="grade_entry.php" class="text-xs text-blue-600 hover:underline">Cancel Edit</a><?php endif; ?>
    </h2>

    <?php if (!$courses): ?>
      <p class="text-sm text-slate-500 bg-slate-50 border rounded-lg p-4">You have no assigned courses for the current academic period, so you can't enter grades yet. Please ask the Administrator to assign your courses.</p>
    <?php else: ?>
    <form method="POST" class="space-y-6"><?= csrf_field() ?>
      <input type="hidden" name="action" value="save_grade">
      <?php if ($edit_grade): ?><input type="hidden" name="grade_id" value="<?= (int)$edit_grade['id'] ?>"><?php endif; ?>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div><label class="<?= $lb ?>">Student</label>
          <select name="student_fk" required class="<?= $in ?>"><option value="">-- Select Student --</option>
            <?php foreach ($students as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (($edit_grade['student_id'] ?? 0) == $s['id']) ? 'selected' : '' ?>>
              <?= e($s['student_id'] . ' - ' . $s['last_name'] . ', ' . $s['first_name']) ?></option><?php endforeach; ?></select></div>
        <div><label class="<?= $lb ?>">Course (assigned to you)</label>
          <select name="assignment_id" required class="<?= $in ?>"><option value="">-- Select Course --</option>
            <?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $selAsg == $c['id'] ? 'selected' : '' ?>>
              <?= e($c['subject_code'] . ' - ' . $c['subject_title']) ?></option><?php endforeach; ?></select></div>
      </div>

      <?php $n = 0; foreach ($terms as $t => [$label, $wt, $box, $titleCls, $innerBorder, $quizLabel, $shortName]): $n++; ?>
      <div class="p-4 rounded-xl border space-y-4 <?= $box ?>">
        <span class="text-xs font-bold uppercase tracking-wider block <?= $titleCls ?>"><?= $n ?>. <?= $label ?> Grade Components (<?= $wt ?> Weight of Final)</span>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div><label class="block text-xs font-bold text-slate-700 mb-1"><?= $shortName ?> Major Exam (40%)</label>
            <input type="number" step="0.01" min="0" max="100" name="<?= $t ?>_exam" value="<?= e($edit_grade[$t . '_exam'] ?? '') ?>" placeholder="0-100" required class="w-full px-3 py-1.5 border rounded-lg text-sm bg-white"></div>
          <div><label class="block text-xs font-bold text-slate-700 mb-1"><?= $shortName ?> Lab Activity / Project (40%)</label>
            <input type="number" step="0.01" min="0" max="100" name="<?= $t ?>_lab_project" value="<?= e($edit_grade[$t . '_lab_project'] ?? '') ?>" placeholder="0-100" required class="w-full px-3 py-1.5 border rounded-lg text-sm bg-white"></div>
        </div>

        <div class="bg-white p-3 rounded-lg border space-y-2 <?= $innerBorder ?>">
          <div class="flex justify-between items-center"><span class="text-xs font-bold text-slate-700"><?= $quizLabel ?> (15% Weight)</span>
            <button type="button" onclick="addQuizRow('<?= $t ?>')" class="text-xs text-blue-600 hover:text-blue-800 font-semibold">+ Add Quiz</button></div>
          <div id="<?= $t ?>-quiz-container" class="space-y-2">
            <?php if ($items[$t]['q']) foreach ($items[$t]['q'] as $r) echo quiz_row($t, $r['quiz_name'], $r['score'], $r['total']);
                  else echo quiz_row($t, strtoupper($t) . ' Quiz 1'); ?>
          </div>
        </div>

        <div class="bg-white p-3 rounded-lg border space-y-2 <?= $innerBorder ?>">
          <div class="flex justify-between items-center"><span class="text-xs font-bold text-slate-700"><?= strtoupper($t) ?> Assignments / Attendance / Behavior (5% Weight)</span>
            <button type="button" onclick="addAssignRow('<?= $t ?>')" class="text-xs text-blue-600 hover:text-blue-800 font-semibold">+ Add Item</button></div>
          <div id="<?= $t ?>-assign-container" class="space-y-2">
            <?php if ($items[$t]['a']) foreach ($items[$t]['a'] as $r) echo assign_row($t, $r['item_name'], $r['score']);
                  else echo assign_row($t, strtoupper($t) . ' Assignment 1'); ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>

      <button class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 rounded-xl text-sm shadow-sm">
        <?= $edit_grade ? 'Update Grade Record' : 'Compute & Save as Draft' ?></button>
    </form>
    <?php endif; ?>
  </div>
</div>

<!-- Student roster -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
  <div class="p-6 border-b"><h2 class="text-lg font-bold">Enrolled Students Roster</h2></div>
  <div class="overflow-x-auto"><table class="w-full text-left text-sm text-slate-600">
    <thead class="bg-slate-50 text-xs uppercase font-semibold text-slate-700"><tr>
      <th class="px-6 py-3">Student ID</th><th class="px-6 py-3">Name</th><th class="px-6 py-3">Course</th><th class="px-6 py-3">Year</th><th class="px-6 py-3 text-right">Actions</th></tr></thead>
    <tbody class="divide-y">
    <?php foreach ($students as $s): ?>
      <tr class="hover:bg-slate-50">
        <td class="px-6 py-3 font-mono font-medium text-slate-900"><?= e($s['student_id']) ?></td>
        <td class="px-6 py-3 font-medium text-slate-900"><?= e($s['last_name'] . ', ' . $s['first_name']) ?></td>
        <td class="px-6 py-3"><?= e($s['course']) ?></td><td class="px-6 py-3"><?= e($s['year_level']) ?></td>
        <td class="px-6 py-3 text-right space-x-2">
          <a href="grade_entry.php?edit_student=<?= (int)$s['id'] ?>" class="text-blue-600 hover:text-blue-800 font-medium text-xs">Edit</a>
          <form method="POST" class="inline" onsubmit="return confirm('Delete this student?');"><?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_student"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <button class="text-rose-600 hover:text-rose-800 font-medium text-xs">Delete</button></form></td>
      </tr>
    <?php endforeach; if (!$students) echo '<tr><td colspan="5" class="px-6 py-6 text-center text-slate-400">No students enrolled yet.</td></tr>'; ?>
    </tbody></table></div>
</div>

<!-- My grade records -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
  <div class="p-6 border-b"><h2 class="text-lg font-bold">My Grade Records (Midterm 40% | Final Term 60%)</h2></div>
  <div class="overflow-x-auto"><table class="w-full text-left text-sm text-slate-600">
    <thead class="bg-slate-50 text-xs uppercase font-semibold text-slate-700"><tr>
      <th class="px-4 py-3">Student</th><th class="px-4 py-3">Subject</th><th class="px-4 py-3 text-center">Midterm</th><th class="px-4 py-3 text-center">Final Term</th>
      <th class="px-4 py-3 text-center">Rating</th><th class="px-4 py-3 text-center">GP</th><th class="px-4 py-3 text-center">Remarks</th>
      <th class="px-4 py-3 text-center">Status</th><th class="px-4 py-3 text-right">Actions</th></tr></thead>
    <tbody class="divide-y text-xs">
    <?php foreach ($grades as $g): $open = in_array($g['status'], ['draft', 'rejected'], true); ?>
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 font-medium text-slate-900"><?= e($g['last_name'] . ', ' . $g['first_name']) ?><br><span class="font-mono text-slate-400"><?= e($g['student_num']) ?></span></td>
        <td class="px-4 py-3 font-medium"><?= e($g['subject_code']) ?><br><span class="text-slate-400"><?= e($g['subject_title']) ?></span></td>
        <td class="px-4 py-3 text-center font-semibold text-amber-700"><?= number_format($g['mt_grade'], 2) ?>%</td>
        <td class="px-4 py-3 text-center font-semibold text-indigo-700"><?= number_format($g['ft_grade'], 2) ?>%</td>
        <td class="px-4 py-3 text-center font-bold text-slate-900 text-sm"><?= number_format($g['final_rating'], 2) ?>%</td>
        <td class="px-4 py-3 text-center font-bold font-mono text-sm <?= $g['grade_point'] <= 3.0 ? 'text-emerald-600' : 'text-rose-600' ?>"><?= number_format($g['grade_point'], 2) ?></td>
        <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full text-[11px] font-semibold <?= $g['remarks'] === 'Passed' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>"><?= e($g['remarks']) ?></span></td>
        <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full text-[11px] font-semibold <?= $badge[$g['status']] ?>"><?= e(ucfirst($g['status'])) ?></span>
          <?php if ($g['status'] === 'rejected' && $g['review_note']): ?><div class="text-rose-600 mt-1">Dean: <?= e($g['review_note']) ?></div><?php endif; ?></td>
        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
          <?php if ($open): ?>
            <a href="grade_entry.php?edit_grade=<?= (int)$g['id'] ?>" class="text-blue-600 hover:text-blue-800 font-medium">Edit</a>
            <form method="POST" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="submit_grade"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
              <button class="text-emerald-600 hover:text-emerald-800 font-medium">Submit</button></form>
            <form method="POST" class="inline" onsubmit="return confirm('Delete this grade record?');"><?= csrf_field() ?><input type="hidden" name="action" value="delete_grade"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
              <button class="text-rose-600 hover:text-rose-800 font-medium">Delete</button></form>
          <?php else: ?><span class="text-slate-400">Locked</span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; if (!$grades) echo '<tr><td colspan="9" class="px-6 py-8 text-center text-slate-400">No grades recorded yet.</td></tr>'; ?>
    </tbody></table></div>
</div>

<script>
function addQuizRow(prefix) {
    const container = document.getElementById(`${prefix}-quiz-container`);
    const count = container.children.length + 1;
    const div = document.createElement('div');
    div.className = 'flex gap-2 items-center';
    div.innerHTML = `
        <input type="text" name="${prefix}_quiz_name[]" value="${prefix.toUpperCase()} Quiz ${count}" class="flex-1 px-2.5 py-1.5 border rounded text-xs">
        <input type="number" step="0.01" min="0" name="${prefix}_quiz_score[]" placeholder="Score" required class="w-24 px-2.5 py-1.5 border rounded text-xs">
        <input type="number" step="0.01" min="1" name="${prefix}_quiz_total[]" placeholder="Items" required class="w-24 px-2.5 py-1.5 border rounded text-xs">
        <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 font-bold px-2 text-sm">&times;</button>`;
    container.appendChild(div);
}
function addAssignRow(prefix) {
    const container = document.getElementById(`${prefix}-assign-container`);
    const count = container.children.length + 1;
    const div = document.createElement('div');
    div.className = 'flex gap-2 items-center';
    div.innerHTML = `
        <input type="text" name="${prefix}_assign_name[]" value="${prefix.toUpperCase()} Item ${count}" class="flex-1 px-2.5 py-1.5 border rounded text-xs">
        <input type="number" step="0.01" min="0" max="100" name="${prefix}_assign_score[]" placeholder="Score (%)" required class="w-32 px-2.5 py-1.5 border rounded text-xs">
        <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 font-bold px-2 text-sm">&times;</button>`;
    container.appendChild(div);
}
</script>
<?php page_end();