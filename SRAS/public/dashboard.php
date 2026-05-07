
<?php
require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/middleware/auth.php';

// 🔐 This single line protects the entire page
$user = Auth::requireLogin();

$db = Database::getInstance();

// Fetch this user's upcoming appointments
$stmt = $db->prepare("
  SELECT a.reference_no, a.appointment_date, a.start_time, a.status,
         at.name AS type_name, d.name AS dept_name
  FROM   appointments a
  JOIN   appointment_types at ON a.appointment_type_id = at.id
  JOIN   departments d        ON a.department_id = d.id
  WHERE  a.user_id = ?
    AND  a.deleted_at IS NULL
  ORDER BY a.appointment_date DESC
  LIMIT 10
");
$stmt->execute([$user['id']]);
$appointments = $stmt->fetchAll();

// Count stats
$stmtStats = $db->prepare("
  SELECT
    COUNT(*) AS total,
    SUM(status = 'pending')   AS pending,
    SUM(status = 'confirmed') AS confirmed,
    SUM(status = 'completed') AS completed
  FROM appointments
  WHERE user_id = ? AND deleted_at IS NULL
");
$stmtStats->execute([$user['id']]);
$stats = $stmtStats->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — SRAS</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root {
    --navy: #1a3a5c; --amber: #f59e0b;
    --text: #0f172a; --muted: #64748b;
    --border: #e2e8f0; --surface: #f8fafc;
    --font: 'DM Sans', system-ui, sans-serif;
    --serif: 'DM Serif Display', Georgia, serif;
  }
  body { font-family: var(--font); color: var(--text); background: var(--surface); min-height: 100vh; }

  /* Nav */
  nav {
    background: var(--navy); color: white;
    display: flex; align-items: center; justify-content: space-between;
    padding: .875rem 2rem;
  }
  .nav-logo { font-family: var(--serif); font-size: 1.4rem; letter-spacing: .04em; }
  .nav-user { display: flex; align-items: center; gap: 1rem; font-size: .875rem; }
  .nav-user a { color: #94b8d6; text-decoration: none; }
  .nav-user a:hover { color: white; }

  /* Layout */
  main { max-width: 1100px; margin: 0 auto; padding: 2.5rem 1.5rem; }
  .page-title { font-family: var(--serif); font-size: 2rem; font-weight: normal; margin-bottom: .35rem; }
  .page-sub   { color: var(--muted); font-size: .9rem; margin-bottom: 2.5rem; }

  /* Stat cards */
  .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 2.5rem; }
  .stat-card {
    background: white; border: 1px solid var(--border);
    border-radius: 10px; padding: 1.25rem 1.5rem;
  }
  .stat-label { font-size: .75rem; font-weight: 500; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; }
  .stat-value { font-size: 2rem; font-weight: 600; margin-top: .25rem; }
  .stat-card.accent .stat-value { color: var(--navy); }

  /* Quick actions */
  .section-title { font-size: 1rem; font-weight: 500; margin-bottom: 1rem; }
  .actions { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2.5rem; }
  .action-card {
    background: white; border: 1.5px solid var(--border); border-radius: 10px;
    padding: 1.25rem; cursor: pointer; text-decoration: none; color: inherit;
    transition: border-color .15s, box-shadow .15s;
    display: flex; flex-direction: column; gap: .5rem;
  }
  .action-card:hover { border-color: var(--navy); box-shadow: 0 0 0 3px rgba(26,58,92,.08); }
  .action-icon { font-size: 1.5rem; }
  .action-title { font-weight: 500; font-size: .9375rem; }
  .action-desc  { font-size: .8rem; color: var(--muted); }

  /* Appointments table */
  .card { background: white; border: 1px solid var(--border); border-radius: 10px; overflow: hidden; }
  .card-header { padding: 1rem 1.5rem; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
  table { width: 100%; border-collapse: collapse; }
  th { font-size: .75rem; font-weight: 500; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; padding: .75rem 1.5rem; text-align: left; background: var(--surface); }
  td { padding: .875rem 1.5rem; font-size: .875rem; border-top: 1px solid var(--border); }
  .badge {
    display: inline-block; padding: .2rem .65rem; border-radius: 20px;
    font-size: .75rem; font-weight: 500;
  }
  .badge-pending   { background: #fefce8; color: #854d0e; }
  .badge-confirmed { background: #f0fdf4; color: #15803d; }
  .badge-completed { background: #eff6ff; color: #1d4ed8; }
  .badge-cancelled { background: #fef2f2; color: #dc2626; }

  .empty-state { text-align: center; padding: 3rem; color: var(--muted); }
  .empty-state p { margin-top: .5rem; font-size: .875rem; }
</style>
</head>
<body>

<nav>
  <span class="nav-logo">SRAS</span>
  <div class="nav-user">
    <span>Hello, <?= htmlspecialchars($user['first_name'] ?? $user['name']) ?></span>
    <a href="/SRAS/public/logout.php">Sign out</a>
  </div>
</nav>

<main>
  <h1 class="page-title">Dashboard</h1>
  <p class="page-sub">Manage your registrar appointments</p>

  <!-- Stats -->
  <div class="stats">
    <div class="stat-card accent">
      <div class="stat-label">Total appointments</div>
      <div class="stat-value"><?= (int)$stats['total'] ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Pending</div>
      <div class="stat-value" style="color:#854d0e"><?= (int)$stats['pending'] ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Confirmed</div>
      <div class="stat-value" style="color:#15803d"><?= (int)$stats['confirmed'] ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Completed</div>
      <div class="stat-value" style="color:#1d4ed8"><?= (int)$stats['completed'] ?></div>
    </div>
  </div>

  <!-- Quick actions -->
  <h2 class="section-title">Quick actions</h2>
  <div class="actions">
    <a href="appointments/book.php" class="action-card">
      <div class="action-title">Book appointment</div>
      <div class="action-desc">Schedule a new visit to the registrar</div>
    </a>
    <a href="appointments/index.php" class="action-card">
      <div class="action-title">My appointments</div>
      <div class="action-desc">View, reschedule, or cancel</div>
    </a>
    <a href="notifications.php" class="action-card">
      <div class="action-title">Notifications</div>
      <div class="action-desc">Reminders and status updates</div>
    </a>
    <a href="profile.php" class="action-card">
      <div class="action-title">My profile</div>
      <div class="action-desc">Update contact information</div>
    </a>
  </div>

  <!-- Recent appointments -->
  <div class="card">
    <div class="card-header">
      <h2 class="section-title" style="margin:0">Recent appointments</h2>
      <a href="appointments/index.php" style="font-size:.85rem;color:var(--navy);text-decoration:none">View all →</a>
    </div>
    <?php if (empty($appointments)): ?>
      <div class="empty-state">
        <div style="font-size:2rem"></div>
        <p>No appointments yet. <a href="appointments/book.php">Book your first one!</a></p>
      </div>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Reference</th>
            <th>Type</th>
            <th>Department</th>
            <th>Date &amp; Time</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($appointments as $appt): ?>
          <tr>
            <td><code><?= htmlspecialchars($appt['reference_no']) ?></code></td>
            <td><?= htmlspecialchars($appt['type_name']) ?></td>
            <td><?= htmlspecialchars($appt['dept_name']) ?></td>
            <td>
              <?= date('M j, Y', strtotime($appt['appointment_date'])) ?>
              at <?= date('g:i A', strtotime($appt['start_time'])) ?>
            </td>
            <td>
              <span class="badge badge-<?= htmlspecialchars($appt['status']) ?>">
                <?= ucfirst(htmlspecialchars($appt['status'])) ?>
              </span>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</main>
</body>
</html>
