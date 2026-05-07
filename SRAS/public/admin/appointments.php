<?php
require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/middleware/auth.php';

$user = Auth::requireRole(['registrar', 'admin']);
$db   = Database::getInstance();

$flash = null;

// Handle actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $id     = $_GET['id'];

    $allowed_actions = ['confirm', 'complete', 'cancel'];
    if (in_array($action, $allowed_actions)) {
        $statusMap = ['confirm' => 'confirmed', 'complete' => 'completed', 'cancel' => 'cancelled'];
        $newStatus = $statusMap[$action];

        $cur = $db->prepare("SELECT status FROM appointments WHERE id = ?");
        $cur->execute([$id]);
        $current = $cur->fetchColumn();

        if ($current) {
            $db->prepare("
                INSERT INTO appointment_history (appointment_id, changed_by, old_status, new_status)
                VALUES (?, ?, ?, ?)
            ")->execute([$id, $user['id'], $current, $newStatus]);

            $db->prepare("UPDATE appointments SET status = ?, updated_at = NOW() WHERE id = ?")
               ->execute([$newStatus, $id]);

            $flash = ['type' => 'success', 'message' => 'Appointment ' . $newStatus . ' successfully.'];
        }
    }
    $qs = http_build_query(array_diff_key($_GET, ['action' => 1, 'id' => 1]));
    header('Location: /SRAS/public/admin/appointments.php' . ($qs ? '?' . $qs : ''));
    exit;
}

// Pending count for badge
$pendingCount = (int)$db->query("SELECT COUNT(*) FROM appointments WHERE status = 'pending' AND deleted_at IS NULL")->fetchColumn();

// Filters
$status = $_GET['status'] ?? 'all';
$date   = $_GET['date']   ?? '';
$search = trim($_GET['search'] ?? '');
$dept   = (int)($_GET['dept'] ?? 0);

$allowed_statuses = ['all', 'pending', 'confirmed', 'completed', 'cancelled', 'no_show'];
if (!in_array($status, $allowed_statuses)) $status = 'all';

$conditions = ['a.deleted_at IS NULL'];
$params     = [];

if ($status !== 'all') { $conditions[] = 'a.status = ?'; $params[] = $status; }
if ($date)             { $conditions[] = 'a.appointment_date = ?'; $params[] = $date; }
if ($dept)             { $conditions[] = 'a.department_id = ?'; $params[] = $dept; }
if ($search) {
    $conditions[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR a.reference_no LIKE ?)';
    $s = "%$search%";
    $params = array_merge($params, [$s, $s, $s, $s]);
}

$where = 'WHERE ' . implode(' AND ', $conditions);

$stmt = $db->prepare("
    SELECT a.id, a.reference_no, a.appointment_date, a.start_time, a.end_time, a.status,
           u.first_name, u.last_name, u.email, u.school_id,
           at.name AS type_name, d.name AS dept_name
    FROM   appointments a
    JOIN   users u              ON a.user_id = u.id
    JOIN   appointment_types at ON a.appointment_type_id = at.id
    JOIN   departments d        ON a.department_id = d.id
    $where
    ORDER BY a.appointment_date ASC, a.start_time ASC
");
$stmt->execute($params);
$appointments = $stmt->fetchAll();

$depts       = $db->query("SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name")->fetchAll();
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Appointments — Admin SRAS</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
  --navy: #1a3a5c; --text: #0f172a; --muted: #64748b;
  --border: #e2e8f0; --surface: #f8fafc;
  --font: 'DM Sans', system-ui, sans-serif;
  --serif: 'DM Serif Display', Georgia, serif;
}
body { font-family: var(--font); color: var(--text); background: var(--surface); min-height: 100vh; display: flex; }
.sidebar { width: 230px; background: var(--navy); min-height: 100vh; display: flex; flex-direction: column; flex-shrink: 0; position: sticky; top: 0; height: 100vh; }
.sidebar-logo { font-family: var(--serif); font-size: 1.5rem; color: white; padding: 1.5rem; border-bottom: 1px solid rgba(255,255,255,.1); }
.sidebar-label { font-size: .7rem; font-weight: 600; color: #94b8d6; text-transform: uppercase; letter-spacing: .08em; padding: 1.25rem 1.25rem .5rem; }
.sidebar-nav { display: flex; flex-direction: column; gap: .25rem; padding: 0 .75rem; }
.nav-item { display: flex; align-items: center; gap: .75rem; padding: .65rem .75rem; border-radius: 8px; color: #b8d4ea; text-decoration: none; font-size: .9rem; transition: all .15s; }
.nav-item:hover { background: rgba(255,255,255,.08); color: white; }
.nav-item.active { background: rgba(255,255,255,.12); color: white; font-weight: 500; }
.nav-icon { font-size: 1.1rem; width: 20px; text-align: center; }
.badge-count { margin-left: auto; background: #e11d48; color: white; font-size: .7rem; font-weight: 600; padding: .15rem .5rem; border-radius: 20px; min-width: 20px; text-align: center; }
.sidebar-footer { margin-top: auto; padding: 1rem; border-top: 1px solid rgba(255,255,255,.1); }
.sidebar-user { font-size: .8rem; color: #94b8d6; margin-bottom: .5rem; }
.sidebar-logout { color: #94b8d6; text-decoration: none; font-size: .8rem; }
.sidebar-logout:hover { color: white; }
.main-content { flex: 1; overflow-y: auto; }
.topbar { background: white; border-bottom: 1px solid var(--border); padding: 1rem 2rem; }
.topbar-title { font-family: var(--serif); font-size: 1.5rem; font-weight: normal; }
.content { padding: 2rem; }
.filter-bar { background: white; border: 1px solid var(--border); border-radius: 10px; padding: 1.25rem; margin-bottom: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end; }
.filter-group { display: flex; flex-direction: column; gap: .35rem; }
.filter-group label { font-size: .75rem; font-weight: 500; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; }
.filter-group input, .filter-group select { padding: .5rem .75rem; border: 1.5px solid var(--border); border-radius: 8px; font-family: var(--font); font-size: .875rem; color: var(--text); background: white; outline: none; }
.filter-group input:focus, .filter-group select:focus { border-color: var(--navy); }
.btn-filter { padding: .55rem 1.25rem; background: var(--navy); color: white; border: none; border-radius: 8px; font-family: var(--font); font-size: .875rem; cursor: pointer; }
.btn-reset { padding: .55rem 1rem; background: white; color: var(--muted); border: 1.5px solid var(--border); border-radius: 8px; font-family: var(--font); font-size: .875rem; cursor: pointer; text-decoration: none; }
.status-tabs { display: flex; gap: .5rem; margin-bottom: 1.25rem; flex-wrap: wrap; }
.tab { padding: .4rem 1rem; border: 1.5px solid var(--border); border-radius: 20px; background: white; font-size: .82rem; color: var(--muted); text-decoration: none; transition: all .15s; }
.tab:hover, .tab.active { border-color: var(--navy); color: var(--navy); background: #f0f5fb; font-weight: 500; }
.card { background: white; border: 1px solid var(--border); border-radius: 10px; overflow: hidden; }
.results-count { font-size: .85rem; color: var(--muted); padding: .875rem 1.25rem; border-bottom: 1px solid var(--border); }
table { width: 100%; border-collapse: collapse; }
th { font-size: .72rem; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; padding: .65rem 1.25rem; text-align: left; background: var(--surface); white-space: nowrap; }
td { padding: .75rem 1.25rem; font-size: .85rem; border-top: 1px solid var(--border); vertical-align: middle; }
tr:hover td { background: #fafbfc; }
.badge { display: inline-block; padding: .2rem .6rem; border-radius: 20px; font-size: .72rem; font-weight: 500; }
.badge-pending   { background: #fefce8; color: #854d0e; }
.badge-confirmed { background: #f0fdf4; color: #15803d; }
.badge-completed { background: #eff6ff; color: #1d4ed8; }
.badge-cancelled { background: #fef2f2; color: #dc2626; }
.badge-no_show   { background: #fdf4ff; color: #7e22ce; }
.action-btns { display: flex; gap: .4rem; }
.btn-sm { padding: .28rem .65rem; border-radius: 6px; font-size: .75rem; font-family: var(--font); cursor: pointer; border: 1px solid; text-decoration: none; white-space: nowrap; }
.btn-confirm  { background: #f0fdf4; border-color: #bbf7d0; color: #15803d; }
.btn-confirm:hover  { background: #dcfce7; }
.btn-complete { background: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; }
.btn-complete:hover { background: #dbeafe; }
.btn-cancel   { background: #fef2f2; border-color: #fecaca; color: #dc2626; }
.btn-cancel:hover   { background: #fee2e2; }
.empty-state { text-align: center; padding: 3rem; color: var(--muted); }
.alert { padding: .75rem 1.25rem; border-radius: 8px; font-size: .875rem; margin-bottom: 1.25rem; border: 1px solid; }
.alert-success { background: #f0fdf4; border-color: #bbf7d0; color: #15803d; }
</style>
</head>
<body>

<aside class="sidebar">
  <div class="sidebar-logo">SRAS</div>
  <div class="sidebar-label">Main</div>
  <nav class="sidebar-nav">
    <a href="/SRAS/public/admin/dashboard.php" class="nav-item <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
      <span class="nav-icon">📊</span> Dashboard
    </a>
    <a href="/SRAS/public/admin/appointments.php" class="nav-item <?= $currentPage === 'appointments.php' ? 'active' : '' ?>">
      <span class="nav-icon">📅</span> Appointments
      <?php if ($pendingCount > 0): ?>
        <span class="badge-count"><?= $pendingCount ?></span>
      <?php endif; ?>
    </a>
    <a href="/SRAS/public/admin/users.php" class="nav-item <?= $currentPage === 'users.php' ? 'active' : '' ?>">
      <span class="nav-icon">👥</span> Users
    </a>
  </nav>
  <div class="sidebar-label">Account</div>
  <nav class="sidebar-nav">
    <a href="/SRAS/public/dashboard.php" class="nav-item">
      <span class="nav-icon">🏠</span> Student view
    </a>
  </nav>
  <div class="sidebar-footer">
    <div class="sidebar-user"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></div>
    <a href="/SRAS/public/logout.php" class="sidebar-logout">Sign out</a>
  </div>
</aside>

<div class="main-content">
  <div class="topbar">
    <h1 class="topbar-title">Appointments</h1>
  </div>

  <div class="content">

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <form method="GET" action="/SRAS/public/admin/appointments.php">
      <div class="filter-bar">
        <div class="filter-group">
          <label>Search</label>
          <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Name, email, reference...">
        </div>
        <div class="filter-group">
          <label>Date</label>
          <input type="date" name="date" value="<?= htmlspecialchars($date) ?>">
        </div>
        <div class="filter-group">
          <label>Department</label>
          <select name="dept">
            <option value="">All departments</option>
            <?php foreach ($depts as $d): ?>
              <option value="<?= $d['id'] ?>" <?= $dept == $d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn-filter">Search</button>
        <a href="/SRAS/public/admin/appointments.php" class="btn-reset">Reset</a>
      </div>
    </form>

    <div class="status-tabs">
      <?php foreach (['all' => 'All', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $val => $label): ?>
        <a href="?status=<?= $val ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $date ? '&date=' . urlencode($date) : '' ?><?= $dept ? '&dept=' . $dept : '' ?>"
           class="tab <?= $status === $val ? 'active' : '' ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <div class="results-count"><?= count($appointments) ?> appointment<?= count($appointments) !== 1 ? 's' : '' ?> found</div>
      <?php if (empty($appointments)): ?>
        <div class="empty-state">No appointments found matching your filters.</div>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Reference</th>
              <th>Student</th>
              <th>Service</th>
              <th>Department</th>
              <th>Date &amp; Time</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($appointments as $a): ?>
            <tr>
              <td><code style="font-size:.78rem"><?= htmlspecialchars($a['reference_no']) ?></code></td>
              <td>
                <div style="font-weight:500"><?= htmlspecialchars($a['first_name'] . ' ' . $a['last_name']) ?></div>
                <div style="font-size:.78rem;color:var(--muted)"><?= htmlspecialchars($a['email']) ?></div>
              </td>
              <td><?= htmlspecialchars($a['type_name']) ?></td>
              <td><?= htmlspecialchars($a['dept_name']) ?></td>
              <td>
                <?= date('M j, Y', strtotime($a['appointment_date'])) ?><br>
                <span style="color:var(--muted);font-size:.8rem"><?= date('g:i A', strtotime($a['start_time'])) ?></span>
              </td>
              <td><span class="badge badge-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span></td>
              <td>
                <div class="action-btns">
                  <?php if ($a['status'] === 'pending'): ?>
                    <a href="?action=confirm&id=<?= urlencode($a['id']) ?>&status=<?= $status ?>"
                       class="btn-sm btn-confirm"
                       onclick="return confirm('Confirm this appointment?')">Confirm</a>
                  <?php endif; ?>
                  <?php if ($a['status'] === 'confirmed'): ?>
                    <a href="?action=complete&id=<?= urlencode($a['id']) ?>&status=<?= $status ?>"
                       class="btn-sm btn-complete"
                       onclick="return confirm('Mark as completed?')">Complete</a>
                  <?php endif; ?>
                  <?php if (in_array($a['status'], ['pending', 'confirmed'])): ?>
                    <a href="?action=cancel&id=<?= urlencode($a['id']) ?>&status=<?= $status ?>"
                       class="btn-sm btn-cancel"
                       onclick="return confirm('Cancel this appointment?')">Cancel</a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

  </div>
</div>
</body>
</html>
