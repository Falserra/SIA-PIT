<?php
require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/middleware/auth.php';

$user = Auth::requireRole(['registrar', 'admin']);
$db   = Database::getInstance();

$stats = $db->query("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'pending')    AS pending,
        SUM(status = 'confirmed')  AS confirmed,
        SUM(status = 'completed')  AS completed,
        SUM(status = 'cancelled')  AS cancelled,
        SUM(DATE(appointment_date) = CURDATE()) AS today
    FROM appointments
    WHERE deleted_at IS NULL
")->fetch();

$totalUsers   = $db->query("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL")->fetchColumn();
$pendingCount = (int)$stats['pending'];

$todayAppts = $db->query("
    SELECT a.reference_no, a.start_time, a.status,
           u.first_name, u.last_name,
           at.name AS type_name, d.name AS dept_name
    FROM   appointments a
    JOIN   users u              ON a.user_id = u.id
    JOIN   appointment_types at ON a.appointment_type_id = at.id
    JOIN   departments d        ON a.department_id = d.id
    WHERE  DATE(a.appointment_date) = CURDATE()
      AND  a.deleted_at IS NULL
    ORDER BY a.start_time ASC
    LIMIT 10
")->fetchAll();

$pendingAppts = $db->query("
    SELECT a.id, a.reference_no, a.appointment_date, a.start_time,
           u.first_name, u.last_name,
           at.name AS type_name
    FROM   appointments a
    JOIN   users u              ON a.user_id = u.id
    JOIN   appointment_types at ON a.appointment_type_id = at.id
    WHERE  a.status = 'pending' AND a.deleted_at IS NULL
    ORDER BY a.appointment_date ASC, a.start_time ASC
    LIMIT 5
")->fetchAll();

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard — SRAS</title>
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
.topbar { background: white; border-bottom: 1px solid var(--border); padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; }
.topbar-title { font-family: var(--serif); font-size: 1.5rem; font-weight: normal; }
.topbar-date { font-size: .85rem; color: var(--muted); }
.content { padding: 2rem; }
.alert-banner { background: #fefce8; border: 1px solid #fde68a; border-radius: 10px; padding: 1rem 1.25rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: .75rem; font-size: .9rem; color: #854d0e; }
.alert-banner a { color: #854d0e; font-weight: 600; margin-left: .25rem; }
.stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
.stat-card { background: white; border: 1px solid var(--border); border-radius: 10px; padding: 1.25rem; }
.stat-label { font-size: .72rem; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; }
.stat-value { font-size: 2rem; font-weight: 600; margin-top: .25rem; }
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
.card { background: white; border: 1px solid var(--border); border-radius: 10px; overflow: hidden; }
.card-header { padding: .875rem 1.25rem; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
.card-title { font-size: .9rem; font-weight: 500; }
.card-link { font-size: .8rem; color: var(--navy); text-decoration: none; }
table { width: 100%; border-collapse: collapse; }
th { font-size: .72rem; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; padding: .65rem 1.25rem; text-align: left; background: var(--surface); }
td { padding: .75rem 1.25rem; font-size: .85rem; border-top: 1px solid var(--border); }
.badge { display: inline-block; padding: .2rem .6rem; border-radius: 20px; font-size: .72rem; font-weight: 500; }
.badge-pending   { background: #fefce8; color: #854d0e; }
.badge-confirmed { background: #f0fdf4; color: #15803d; }
.badge-completed { background: #eff6ff; color: #1d4ed8; }
.badge-cancelled { background: #fef2f2; color: #dc2626; }
.btn-confirm { padding: .3rem .75rem; background: #f0fdf4; border: 1px solid #bbf7d0; color: #15803d; border-radius: 6px; font-size: .78rem; cursor: pointer; font-family: var(--font); text-decoration: none; }
.btn-confirm:hover { background: #dcfce7; }
.empty-row td { text-align: center; color: var(--muted); padding: 2rem; }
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
    <h1 class="topbar-title">Admin Dashboard</h1>
    <span class="topbar-date"><?= date('l, F j, Y') ?></span>
  </div>

  <div class="content">

    <?php if ($pendingCount > 0): ?>
    <div class="alert-banner">
      ⚠️ <strong><?= $pendingCount ?> appointment<?= $pendingCount > 1 ? 's' : '' ?></strong> waiting for your confirmation.
      <a href="/SRAS/public/admin/appointments.php?status=pending">Review now →</a>
    </div>
    <?php endif; ?>

    <div class="stats">
      <div class="stat-card">
        <div class="stat-label">Total appointments</div>
        <div class="stat-value" style="color:var(--navy)"><?= (int)$stats['total'] ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Today</div>
        <div class="stat-value" style="color:#854d0e"><?= (int)$stats['today'] ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Pending</div>
        <div class="stat-value" style="color:#854d0e"><?= $pendingCount ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Confirmed</div>
        <div class="stat-value" style="color:#15803d"><?= (int)$stats['confirmed'] ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Completed</div>
        <div class="stat-value" style="color:#1d4ed8"><?= (int)$stats['completed'] ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Total users</div>
        <div class="stat-value"><?= (int)$totalUsers ?></div>
      </div>
    </div>

    <div class="grid-2">
      <div class="card">
        <div class="card-header">
          <span class="card-title">Today's appointments</span>
          <a href="/SRAS/public/admin/appointments.php?date=<?= date('Y-m-d') ?>" class="card-link">View all →</a>
        </div>
        <table>
          <thead><tr><th>Time</th><th>Student</th><th>Service</th><th>Status</th></tr></thead>
          <tbody>
            <?php if (empty($todayAppts)): ?>
              <tr class="empty-row"><td colspan="4">No appointments today</td></tr>
            <?php else: foreach ($todayAppts as $a): ?>
              <tr>
                <td><?= date('g:i A', strtotime($a['start_time'])) ?></td>
                <td><?= htmlspecialchars($a['first_name'] . ' ' . $a['last_name']) ?></td>
                <td><?= htmlspecialchars($a['type_name']) ?></td>
                <td><span class="badge badge-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>

      <div class="card">
        <div class="card-header">
          <span class="card-title">Needs confirmation</span>
          <a href="/SRAS/public/admin/appointments.php?status=pending" class="card-link">View all →</a>
        </div>
        <table>
          <thead><tr><th>Student</th><th>Date</th><th>Service</th><th></th></tr></thead>
          <tbody>
            <?php if (empty($pendingAppts)): ?>
              <tr class="empty-row"><td colspan="4">No pending appointments 🎉</td></tr>
            <?php else: foreach ($pendingAppts as $a): ?>
              <tr>
                <td><?= htmlspecialchars($a['first_name'] . ' ' . $a['last_name']) ?></td>
                <td><?= date('M j', strtotime($a['appointment_date'])) ?></td>
                <td><?= htmlspecialchars($a['type_name']) ?></td>
                <td>
                  <a href="/SRAS/public/admin/appointments.php?action=confirm&id=<?= urlencode($a['id']) ?>"
                     class="btn-confirm"
                     onclick="return confirm('Confirm this appointment?')">Confirm</a>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>
</body>
</html>
