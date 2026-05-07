<?php
require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/middleware/auth.php';

$user = Auth::requireLogin();
$db   = Database::getInstance();

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
    Auth::verifyCsrf();
    $cancel_id = $_POST['cancel_id'];

    // Verify ownership and that it's cancellable
    $chk = $db->prepare("SELECT id, status, appointment_date, start_time FROM appointments WHERE id = ? AND user_id = ? AND deleted_at IS NULL");
    $chk->execute([$cancel_id, $user['id']]);
    $appt = $chk->fetch();

    $canCancel = false;
    if ($appt && in_array($appt['status'], ['pending', 'confirmed'])) {
        $apptTime = strtotime($appt['appointment_date'] . ' ' . $appt['start_time']);
        if ($apptTime > time() + (CANCELLATION_CUTOFF_HOURS * 3600)) {
            $canCancel = true;
        }
    }

    if ($canCancel) {
        $db->prepare("UPDATE appointments SET status = 'cancelled', cancellation_reason = 'Cancelled by student', updated_at = NOW() WHERE id = ?")
           ->execute([$cancel_id]);
        $flash = ['type' => 'success', 'message' => 'Appointment cancelled successfully.'];
    } else {
        $flash = ['type' => 'error', 'message' => 'This appointment cannot be cancelled (too close to appointment time or already completed).'];
    }
}

$flash = $flash ?? ($_SESSION['flash'] ?? null);
unset($_SESSION['flash']);

// Filter
$filter = $_GET['status'] ?? 'all';
$allowed = ['all', 'pending', 'confirmed', 'completed', 'cancelled'];
if (!in_array($filter, $allowed)) $filter = 'all';

$where = $filter === 'all' ? '' : "AND a.status = '$filter'";

$stmt = $db->prepare("
    SELECT a.id, a.reference_no, a.appointment_date, a.start_time, a.end_time,
           a.status, a.purpose,
           at.name AS type_name, at.duration_minutes,
           d.name  AS dept_name, d.location AS dept_location
    FROM   appointments a
    JOIN   appointment_types at ON a.appointment_type_id = at.id
    JOIN   departments d        ON a.department_id = d.id
    WHERE  a.user_id = ?
      AND  a.deleted_at IS NULL
      $where
    ORDER BY a.appointment_date DESC, a.start_time DESC
");
$stmt->execute([$user['id']]);
$appointments = $stmt->fetchAll();

$csrf = Auth::csrfToken();
?>



<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Appointments — SRAS</title>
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
.nav-logo { font-family: var(--serif); font-size: 1.4rem; letter-spacing: .04em; text-decoration: none; color: white; }
.nav-user { display: flex; align-items: center; gap: 1rem; font-size: .875rem; }
.nav-user a { color: #94b8d6; text-decoration: none; }
.nav-user a:hover { color: white; }
main { max-width: 1000px; margin: 0 auto; padding: 2.5rem 1.5rem; }
.breadcrumb { font-size: .85rem; color: var(--muted); margin-bottom: 1.5rem; }
.breadcrumb a { color: var(--navy); text-decoration: none; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
.page-title { font-family: var(--serif); font-size: 2rem; font-weight: normal; }
.btn-book { padding: .65rem 1.5rem; background: var(--navy); color: white; border: none; border-radius: 8px; font-family: var(--font); font-size: .9rem; font-weight: 500; cursor: pointer; text-decoration: none; }
.btn-book:hover { background: #14304f; }

/* Filters */
.filters { display: flex; gap: .75rem; margin-bottom: 1.5rem; flex-wrap: wrap; }
.filter-btn { padding: .4rem 1rem; border: 1.5px solid var(--border); border-radius: 20px; background: white; font-family: var(--font); font-size: .85rem; cursor: pointer; color: var(--muted); transition: all .15s; }
.filter-btn:hover, .filter-btn.active { border-color: var(--navy); color: var(--navy); background: #f0f5fb; font-weight: 500; }

/* Cards */
.appt-list { display: flex; flex-direction: column; gap: 1rem; }
.appt-card { background: white; border: 1px solid var(--border); border-radius: 12px; padding: 1.25rem 1.5rem; display: flex; align-items: center; gap: 1.5rem; }
.appt-date-box { text-align: center; min-width: 56px; background: var(--surface); border-radius: 8px; padding: .5rem; }
.appt-month { font-size: .7rem; font-weight: 600; color: var(--muted); text-transform: uppercase; }
.appt-day   { font-size: 1.6rem; font-weight: 600; color: var(--navy); line-height: 1; }
.appt-info  { flex: 1; }
.appt-type  { font-weight: 500; font-size: .9375rem; margin-bottom: .2rem; }
.appt-meta  { font-size: .82rem; color: var(--muted); }
.appt-ref   { font-size: .78rem; color: var(--muted); margin-top: .3rem; font-family: monospace; }
.appt-actions { display: flex; gap: .5rem; }
.btn-sm { padding: .4rem .9rem; border-radius: 6px; font-size: .8rem; font-family: var(--font); cursor: pointer; border: 1.5px solid; transition: all .15s; text-decoration: none; }
.btn-view   { border-color: var(--navy); color: var(--navy); background: white; }
.btn-view:hover { background: #f0f5fb; }
.btn-cancel { border-color: #fecaca; color: #dc2626; background: white; }
.btn-cancel:hover { background: #fef2f2; }

.badge { display: inline-block; padding: .2rem .65rem; border-radius: 20px; font-size: .75rem; font-weight: 500; }
.badge-pending   { background: #fefce8; color: #854d0e; }
.badge-confirmed { background: #f0fdf4; color: #15803d; }
.badge-completed { background: #eff6ff; color: #1d4ed8; }
.badge-cancelled { background: #fef2f2; color: #dc2626; }
.badge-no_show   { background: #fdf4ff; color: #7e22ce; }

.empty-state { text-align: center; padding: 4rem; color: var(--muted); }
.empty-state .empty-icon { font-size: 3rem; margin-bottom: 1rem; }
.empty-state p { margin-bottom: 1.5rem; }

.alert { padding: .75rem 1rem; border-radius: 8px; font-size: .875rem; margin-bottom: 1.25rem; border: 1px solid; }
.alert-success { background: #f0fdf4; border-color: #bbf7d0; color: #15803d; }
.alert-error   { background: #fef2f2; border-color: #fecaca; color: #dc2626; }
</style>
</head>
<body>


<nav>
  <a class="nav-logo" href="/SRAS/public/dashboard.php">SRAS</a>
  <div class="nav-user">
    <span>Hello, <?= htmlspecialchars($user['first_name'] ?? '') ?></span>
    <a href="/SRAS/public/logout.php">Sign out</a>
  </div>
</nav>

<main>
  <div class="breadcrumb">
    <a href="/SRAS/public/dashboard.php">Dashboard</a> › My appointments
  </div>

  <div class="page-header">
    <h1 class="page-title">My appointments</h1>
    <a href="/SRAS/public/appointments/book.php" class="btn-book">+ Book new</a>
  </div>

  <?php if ($flash): ?>
    <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['message']) ?></div>
  <?php endif; ?>

  <!-- Filters -->
  <div class="filters">
    <?php foreach (['all'=>'All','pending'=>'Pending','confirmed'=>'Confirmed','completed'=>'Completed','cancelled'=>'Cancelled'] as $val => $label): ?>
      <a href="?status=<?= $val ?>" class="filter-btn <?= $filter === $val ? 'active' : '' ?>"><?= $label ?></a>
    <?php endforeach; ?>
  </div>

  <!-- Appointment list -->
  <?php if (empty($appointments)): ?>
    <div class="empty-state">
      <div class="empty-icon">📭</div>
      <p>No <?= $filter !== 'all' ? $filter : '' ?> appointments found.</p>
      <a href="/SRAS/public/appointments/book.php" class="btn-book">Book your first appointment</a>
    </div>
  <?php else: ?>
    <div class="appt-list">
      <?php foreach ($appointments as $a):
        $canCancel = in_array($a['status'], ['pending','confirmed'])
                  && strtotime($a['appointment_date'] . ' ' . $a['start_time']) > time() + (CANCELLATION_CUTOFF_HOURS * 3600);
      ?>
      <div class="appt-card">
        <div class="appt-date-box">
          <div class="appt-month"><?= date('M', strtotime($a['appointment_date'])) ?></div>
          <div class="appt-day"><?= date('j', strtotime($a['appointment_date'])) ?></div>
        </div>
        <div class="appt-info">
          <div class="appt-type">
            <?= htmlspecialchars($a['type_name']) ?>
            <span class="badge badge-<?= $a['status'] ?>" style="margin-left:.5rem"><?= ucfirst($a['status']) ?></span>
          </div>
          <div class="appt-meta">
            <?= htmlspecialchars($a['dept_name']) ?> &middot;
            <?= date('g:i A', strtotime($a['start_time'])) ?> – <?= date('g:i A', strtotime($a['end_time'])) ?>
            &middot; <?= htmlspecialchars($a['dept_location']) ?>
          </div>
          <div class="appt-ref">Ref: <?= htmlspecialchars($a['reference_no']) ?></div>
        </div>
        <div class="appt-actions">
          <a href="/SRAS/public/appointments/view.php?id=<?= urlencode($a['id']) ?>" class="btn-sm btn-view">View</a>
          <?php if ($canCancel): ?>
            <form method="POST" onsubmit="return confirm('Cancel this appointment?')">
              <input type="hidden" name="_csrf" value="<?= $csrf ?>">
              <input type="hidden" name="cancel_id" value="<?= htmlspecialchars($a['id']) ?>">
              <button type="submit" class="btn-sm btn-cancel">Cancel</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>
</body>
</html>
