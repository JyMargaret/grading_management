<?php
require_once __DIR__ . '/../includes/layout.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = $_POST['action'] ?? '';
    $me = (int)$_SESSION['user_id'];
    try {
        if ($a === 'create_user') {
            $username = trim($_POST['username']); $full = trim($_POST['full_name']);
            $role = $_POST['role'] ?? ''; $pw = $_POST['password'] ?? '';
            $dept = trim($_POST['department'] ?? '') ?: null; $sno = trim($_POST['student_no'] ?? '');
            if ($username === '' || $full === '') throw new Exception('Username and full name are required.');
            if (!isset(ROLE_LABELS[$role])) throw new Exception('Invalid role.');
            if (strlen($pw) < 8) throw new Exception('Password must be at least 8 characters.');
            $sfk = null;
            if ($role === 'student') {
                $q = $pdo->prepare("SELECT id FROM students WHERE student_id = ?");
                $q->execute([$sno]); $sfk = $q->fetchColumn();
                if (!$sfk) throw new Exception('Student No. not found. Enroll the student first.');
            }
            $pdo->prepare("INSERT INTO users (username, password_hash, full_name, role, department, student_fk) VALUES (?,?,?,?,?,?)")
                ->execute([$username, password_hash($pw, PASSWORD_DEFAULT), $full, $role, $dept, $sfk]);
            audit($pdo, 'user.create', "$username ($role)");
            flash("User '$username' created.");
        } elseif ($a === 'toggle_user') {
            $id = (int)$_POST['id'];
            if ($id === $me) throw new Exception('You cannot deactivate your own account.');
            $pdo->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = ?")->execute([$id]);
            audit($pdo, 'user.toggle', "user #$id"); flash('Account status updated.');
        } elseif ($a === 'change_role') {
            $id = (int)$_POST['id']; $role = $_POST['role'] ?? '';
            if ($id === $me) throw new Exception('You cannot change your own role.');
            if (!isset(ROLE_LABELS[$role])) throw new Exception('Invalid role.');
            $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$role, $id]);
            audit($pdo, 'user.role', "user #$id -> $role"); flash('Role updated.');
        } elseif ($a === 'add_period') {
            $sy = trim($_POST['school_year']); $sem = $_POST['semester'] ?? '';
            if (!preg_match('/^\d{4}-\d{4}$/', $sy)) throw new Exception('School year must look like 2025-2026.');
            $pdo->prepare("INSERT INTO academic_periods (school_year, semester) VALUES (?,?)")->execute([$sy, $sem]);
            audit($pdo, 'period.add', "$sy $sem"); flash('Academic period added.');
        } elseif ($a === 'set_current') {
            $id = (int)$_POST['id'];
            $pdo->prepare("UPDATE academic_periods SET is_current = CASE WHEN id = ? THEN 1 ELSE 0 END")->execute([$id]);
            audit($pdo, 'period.current', "period #$id"); flash('Current academic period updated.');
        }
    } catch (Exception $ex) {
        $msg = $ex instanceof PDOException && in_array((string)$ex->getCode(), ['23000','23505'], true) ? 'That record already exists.' : $ex->getMessage();
        flash($msg, 'err');
    }
    header('Location: index.php'); exit;
}

$users   = $pdo->query("SELECT * FROM users ORDER BY role, username")->fetchAll();
$periods = $pdo->query("SELECT * FROM academic_periods ORDER BY school_year DESC, semester")->fetchAll();
$logs    = $pdo->query("SELECT a.*, u.username FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 20")->fetchAll();

page_start('Administrator');
$in = 'w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none';
$lb = 'block text-xs font-bold text-slate-600 uppercase mb-1';
?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
  <div class="lg:col-span-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-200 h-fit">
    <h2 class="text-lg font-bold mb-4">Create User Account</h2>
    <form method="POST" class="space-y-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="create_user">
      <div><label class="<?= $lb ?>">Full name</label><input name="full_name" required class="<?= $in ?>"></div>
      <div><label class="<?= $lb ?>">Username</label><input name="username" required class="<?= $in ?>"></div>
      <div><label class="<?= $lb ?>">Temporary password (min 8)</label><input type="password" name="password" required minlength="8" class="<?= $in ?>"></div>
      <div><label class="<?= $lb ?>">Role</label>
        <select name="role" class="<?= $in ?>"><?php foreach (ROLE_LABELS as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div><label class="<?= $lb ?>">Department (dean / faculty)</label><input name="department" class="<?= $in ?>"></div>
      <div><label class="<?= $lb ?>">Student No. (students only)</label><input name="student_no" placeholder="2024-00101" class="<?= $in ?>"></div>
      <button class="w-full bg-slate-900 hover:bg-slate-800 text-white py-2.5 rounded-lg text-sm font-medium">Create account</button>
    </form>
  </div>

  <div class="lg:col-span-8 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="p-6 border-b"><h2 class="text-lg font-bold">User Accounts</h2></div>
    <div class="overflow-x-auto"><table class="w-full text-left text-sm">
      <thead class="bg-slate-50 text-xs uppercase text-slate-600"><tr><th class="px-4 py-3">User</th><th class="px-4 py-3">Role</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Actions</th></tr></thead>
      <tbody class="divide-y">
      <?php foreach ($users as $u): $self = $u['id'] == $_SESSION['user_id']; ?>
        <tr>
          <td class="px-4 py-3"><div class="font-medium"><?= e($u['full_name']) ?></div><div class="text-xs text-slate-400 font-mono"><?= e($u['username']) ?></div></td>
          <td class="px-4 py-3">
            <form method="POST" class="flex gap-1"><?= csrf_field() ?><input type="hidden" name="action" value="change_role"><input type="hidden" name="id" value="<?= $u['id'] ?>">
              <select name="role" <?= $self ? 'disabled' : '' ?> class="border rounded px-2 py-1 text-xs"><?php foreach (ROLE_LABELS as $k => $v): ?><option value="<?= $k ?>" <?= $u['role'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
              <?php if (!$self): ?><button class="text-xs text-blue-600 hover:underline">Save</button><?php endif; ?>
            </form></td>
          <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-[11px] font-semibold <?= $u['is_active'] ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>"><?= $u['is_active'] ? 'Active' : 'Deactivated' ?></span></td>
          <td class="px-4 py-3 text-right">
            <?php if (!$self): ?><form method="POST" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_user"><input type="hidden" name="id" value="<?= $u['id'] ?>">
              <button class="text-xs font-medium <?= $u['is_active'] ? 'text-rose-600' : 'text-emerald-600' ?> hover:underline"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button></form><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody></table></div>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
  <div class="lg:col-span-5 bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
    <h2 class="text-lg font-bold mb-4">Academic Periods</h2>
    <form method="POST" class="flex flex-wrap gap-2 mb-4"><?= csrf_field() ?><input type="hidden" name="action" value="add_period">
      <input name="school_year" placeholder="2025-2026" required class="<?= $in ?> !w-32">
      <select name="semester" class="<?= $in ?> !w-28"><option>1st</option><option>2nd</option><option>Summer</option></select>
      <button class="bg-slate-900 text-white px-4 rounded-lg text-sm">Add</button></form>
    <table class="w-full text-sm"><tbody class="divide-y">
      <?php foreach ($periods as $p): ?>
      <tr><td class="py-2"><?= e($p['school_year']) ?> &ndash; <?= e($p['semester']) ?> Sem</td>
        <td class="py-2 text-right"><?php if ($p['is_current']): ?><span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-100 text-blue-800">Current</span>
          <?php else: ?><form method="POST" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="set_current"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="text-xs text-blue-600 hover:underline">Set current</button></form><?php endif; ?></td></tr>
      <?php endforeach; ?>
    </tbody></table>
  </div>

  <div class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="p-6 border-b"><h2 class="text-lg font-bold">Audit Log (latest 20)</h2></div>
    <div class="overflow-x-auto"><table class="w-full text-left text-xs">
      <thead class="bg-slate-50 uppercase text-slate-600"><tr><th class="px-4 py-2">When</th><th class="px-4 py-2">User</th><th class="px-4 py-2">Action</th><th class="px-4 py-2">Details</th></tr></thead>
      <tbody class="divide-y">
      <?php foreach ($logs as $l): ?><tr><td class="px-4 py-2 text-slate-400"><?= e($l['created_at']) ?></td><td class="px-4 py-2"><?= e($l['username'] ?? '-') ?></td><td class="px-4 py-2 font-mono"><?= e($l['action']) ?></td><td class="px-4 py-2"><?= e($l['details']) ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
  </div>
</div>

<div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
  <h2 class="text-lg font-bold mb-2">Database Backup</h2>
  <p class="text-sm text-slate-500">Run from WSL or the VM (PostgreSQL client required):</p>
  <pre class="mt-2 bg-slate-900 text-slate-100 rounded-lg p-3 text-xs overflow-x-auto">pg_dump -h 192.168.56.101 -U myuser myappdb &gt; ~/myappdb_$(date +%F).sql</pre>
</div>
<?php page_end();