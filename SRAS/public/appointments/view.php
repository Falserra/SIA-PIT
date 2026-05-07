<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Appointment Details — SRAS</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
  --navy: #1a3a5c; --text: #0f172a; --muted: #64748b;
  --border: #e2e8f0; --surface: #f8fafc;
  --font: 'DM Sans', system-ui, sans-serif;
  --serif: 'DM Serif Display', Georgia, serif;
}
body { font-family: var(--font); color: var(--text); background: var(--surface); min-height: 100vh; }
nav { background: var(--navy); color: white; display: flex; align-items: center; justify-content: space-between; padding: .875rem 2rem; }
.nav-logo { font-family: var(--serif); font-size: 1.4rem; text-decoration: none; color: white; }
.nav-user { display: flex; gap: 1rem; font-size: .875rem; }
.nav-user a { color: #94b8d6; text-decoration: none; }
main { max-width: 700px; margin: 0 auto; padding: 2.5rem 1.5rem; }
.breadcrumb { font-size: .85rem; color: var(--muted); margin-bottom: 1.5rem; }
.breadcrumb a { color: var(--navy); text-decoration: none; }
.page-title { font-family: var(--serif); font-size: 2rem; font-weight: normal; margin-bottom: 2rem; }
.card { background: white; border: 1px solid var(--border); border-radius: 12px; padding: 1.75rem; margin-bottom: 1.25rem; }
.card-title { font-size: 1rem; font-weight: 500; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; font-size: .78rem; margin-bottom: 1rem; }
.detail-row { display: flex; justify-content: space-between; padding: .65rem 0; border-bottom: 1px solid var(--border); font-size: .9rem; }
.detail-row:last-child { border-bottom: none; }
.detail-label { color: var(--muted); }
.detail-value { font-weight: 500; text-align: right; max-width: 60%; }
.badge { display: inline-block; padding: .25rem .75rem; border-radius: 20px; font-size: .8rem; font-weight: 500; }
.badge-pending   { background: #fefce8; color: #854d0e; }
.badge-confirmed { background: #f0fdf4; color: #15803d; }
.badge-completed { background: #eff6ff; color: #1d4ed8; }
.badge-cancelled { background: #fef2f2; color: #dc2626; }
.ref-box { background: var(--surface); border: 1px solid var(--border); border-radius: 8px; padding: 1rem 1.25rem; text-align: center; margin-bottom: 1.25rem; }
.ref-label { font-size: .78rem; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; }
.ref-number { font-size: 1.4rem; font-weight: 600; color: var(--navy); font-family: monospace; margin-top: .25rem; }
.btn-row { display: flex; gap: 1rem; }
.btn { padding: .65rem 1.5rem; border-radius: 8px; font-family: var(--font); font-size: .9rem; font-weight: 500; cursor: pointer; border: 1.5px solid; text-decoration: none; display: inline-block; }
.btn-outline { border-color: var(--border); color: var(--text); background: white; }
.btn-outline:hover { border-color: var(--navy); color: var(--navy); }
.btn-cancel { border-color: #fecaca; color: #dc2626; background: white; }
.btn-cancel:hover { background: #fef2f2; }
.notes-box { background: var(--surface); border-radius: 8px; padding: 1rem; font-size: .9rem; color: var(--muted); font-style: italic; }
</style>
</head>
<body>
<?php
require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/middleware/auth.php';

$user = Auth::requireLogin();
$db   = Database::getInstance();

$id = $_GET['id'] ?? '';
if (!$id) { header('Location: /SRAS/public/appointments/index.php'); exit; }

$stmt = $db->prepare("
    SELECT a.*, at.name AS type_name, at.duration_minutes,
           d.name AS dept_name, d.location AS dept_location, d.code AS dept_code,
           s.first_name AS staff_first, s.last_name AS staff_last
    FROM   appointments a
    JOIN   appointment_types at ON a.appointment_type_id = at.id
    JOIN   departments d        ON a.department_id = d.id
    LEFT JOIN users s           ON a.assigned_staff_id = s.id
    WHERE  a.id = ? AND a.user_id = ? AND a.deleted_at IS NULL
");
$stmt->execute([$id, $user['id']]);
$a = $stmt->fetch();

if (!$a) { header('Location: /SRAS/public/appointments/index.php'); exit; }

$canCancel = in_array($a['status'], ['pending','confirmed'])
          && strtotime($a['appointment_date'] . ' ' . $a['start_time']) > time() + (CANCELLATION_CUTOFF_HOURS * 3600);

$csrf = Auth::csrfToken();
?>

<nav>
  <a class="nav-logo" href="/SRAS/public/dashboard.php">SRAS</a>
  <div class="nav-user">
    <span>Hello, <?= htmlspecialchars($user['first_name'] ?? '') ?></span>
    <a href="/SRAS/public/logout.php">Sign out</a>
  </div>
</nav>

<main>
  <div class="breadcrumb">
    <a href="/SRAS/public/dashboard.php">Dashboard</a> ›
    <a href="/SRAS/public/appointments/index.php">My appointments</a> ›
    Details
  </div>

  <h1 class="page-title">Appointment details</h1>

  <!-- Reference number -->
  <div class="ref-box">
    <div class="ref-label">Reference number</div>
    <div class="ref-number"><?= htmlspecialchars($a['reference_no']) ?></div>
  </div>

  <!-- Status & basic info -->
  <div class="card">
    <div class="card-title">Appointment info</div>
    <div class="detail-row">
      <span class="detail-label">Status</span>
      <span class="detail-value"><span class="badge badge-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span></span>
    </div>
    <div class="detail-row">
      <span class="detail-label">Service</span>
      <span class="detail-value"><?= htmlspecialchars($a['type_name']) ?></span>
    </div>
    <div class="detail-row">
      <span class="detail-label">Department</span>
      <span class="detail-value"><?= htmlspecialchars($a['dept_name']) ?></span>
    </div>
    <div class="detail-row">
      <span class="detail-label">Location</span>
      <span class="detail-value"><?= htmlspecialchars($a['dept_location']) ?></span>
    </div>
    <div class="detail-row">
      <span class="detail-label">Date</span>
      <span class="detail-value"><?= date('l, F j, Y', strtotime($a['appointment_date'])) ?></span>
    </div>
    <div class="detail-row">
      <span class="detail-label">Time</span>
      <span class="detail-value"><?= date('g:i A', strtotime($a['start_time'])) ?> – <?= date('g:i A', strtotime($a['end_time'])) ?></span>
    </div>
    <div class="detail-row">
      <span class="detail-label">Duration</span>
      <span class="detail-value"><?= $a['duration_minutes'] ?> minutes</span>
    </div>
    <?php if ($a['staff_first']): ?>
    <div class="detail-row">
      <span class="detail-label">Assigned staff</span>
      <span class="detail-value"><?= htmlspecialchars($a['staff_first'] . ' ' . $a['staff_last']) ?></span>
    </div>
    <?php endif; ?>
    <div class="detail-row">
      <span class="detail-label">Booked on</span>
      <span class="detail-value"><?= date('M j, Y g:i A', strtotime($a['created_at'])) ?></span>
    </div>
  </div>

  <!-- Notes -->
  <?php if ($a['purpose'] || $a['student_notes']): ?>
  <div class="card">
    <div class="card-title">Your notes</div>
    <?php if ($a['purpose']): ?>
      <p style="font-size:.85rem;color:var(--muted);margin-bottom:.35rem">Purpose</p>
      <div class="notes-box" style="margin-bottom:1rem"><?= htmlspecialchars($a['purpose']) ?></div>
    <?php endif; ?>
    <?php if ($a['student_notes']): ?>
      <p style="font-size:.85rem;color:var(--muted);margin-bottom:.35rem">Additional notes</p>
      <div class="notes-box"><?= htmlspecialchars($a['student_notes']) ?></div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if ($a['cancellation_reason']): ?>
  <div class="card">
    <div class="card-title">Cancellation reason</div>
    <div class="notes-box"><?= htmlspecialchars($a['cancellation_reason']) ?></div>
  </div>
  <?php endif; ?>

  <!-- Actions -->
  <div class="btn-row">
    <a href="/SRAS/public/appointments/index.php" class="btn btn-outline">← Back to list</a>
    <?php if ($canCancel): ?>
      <form method="POST" action="/SRAS/public/appointments/index.php" onsubmit="return confirm('Are you sure you want to cancel this appointment?')">
        <input type="hidden" name="_csrf" value="<?= $csrf ?>">
        <input type="hidden" name="cancel_id" value="<?= htmlspecialchars($a['id']) ?>">
        <button type="submit" class="btn btn-cancel">Cancel appointment</button>
      </form>
    <?php endif; ?>
  </div>
</main>
</body>
</html>
