<?php
require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/middleware/auth.php';

$user = Auth::requireRole(['registrar', 'admin']);
$db   = Database::getInstance();

$flash = null;

// Handle activate/deactivate
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $target = $_GET['id'];

    if ($target === $user['id']) {
        $flash = ['type' => 'error', 'message' => 'You cannot deactivate your own account.'];
    } elseif ($action === 'deactivate') {
        $db->prepare("UPDATE users SET is_active = 0 WHERE id = ?")->execute([$target]);
        $flash = ['type' => 'success', 'message' => 'User deactivated.'];
    } elseif ($action === 'activate') {
        $db->prepare("UPDATE users SET is_active = 1 WHERE id = ?")->execute([$target]);
        $flash = ['type' => 'success', 'message' => 'User activated.'];
    }

    header('Location: /SRAS/public/admin/users.php');
    exit;
}

// Pending count for badge
$pendingCount = (int)$db->query("SELECT COUNT(*) FROM appointments WHERE status = 'pending' AND deleted_at IS NULL")->fetchColumn();

// Filters
$search     = trim($_GET['search'] ?? '');
$roleFilter = (int)($_GET['role'] ?? 0);

$conditions = ['u.deleted_at IS NULL'];
$params     = [];

if ($search) {
    $conditions[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.school_id LIKE ?)';
    $s = "%$search%";
    $params = array_merge($params, [$s, $s, $s, $s]);
}
if ($roleFilter) {
    $conditions[] = 'u.role_id = ?';
    $params[] = $roleFilter;
}

$where = 'WHERE ' . implode(' AND ', $conditions);

$stmt = $db->prepare("
    SELECT u.id, u.school_id, u.first_name, u.last_name, u.email,
           u.phone, u.is_active, u.is_verified, u.last_login_at, u.created_at,
           r.name AS role
    FROM   users u
    JOIN   roles r ON u.role_id = r.id
    $where
    ORDER BY u.created_at DESC
");
$stmt->execute($params);
$users = $stmt->fetchAll();

$roles       = $db->query("SELECT * FROM roles ORDER BY id")->fetchAll();
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Users — Admin SRAS</title>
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
.card { background: white; border: 1px solid var(--border); border-radius: 10px; overflow: hidden; }
.results-count { font-size: .85rem; color: var(--muted); padding: .875rem 1.25rem; border-bottom: 1px solid var(--border); }
table { width: 100%; border-collapse: collapse; }
th { font-size: .72rem; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; padding: .65rem 1.25rem; text-align: left; background: var(--surface); white-space: nowrap; }
td { padding: .75rem 1.25rem; font-size: .85rem; border-top: 1px solid var(--border); vertical-align: middle; }
tr:hover td { background: #fafbfc; }
.avatar { width: 34px; height: 34px; border-radius: 50%; background: #dbeafe; color: #1d4ed8; display: inline-flex; align-items: center; justify-content: center; font-weight: 600; font-size: .8rem; flex-shrink: 0; }
.user-cell { display: flex; align-items: center; gap: .75rem; }
.badge { display: inline-block; padding: .2rem .6rem; border-radius: 20px; font-size: .72rem; font-weight: 500; }
.badge-student   { background: #eff6ff; color: #1d4ed8; }
.badge-staff     { background: #f0fdf4; color: #15803d; }
.badge-registrar { background: #fefce8; color: #854d0e; }
.badge-admin     { background: #fdf4ff; color: #7e22ce; }
.badge-active    { background: #f0fdf4; color: #15803d; }
.badge-inactive  { background: #fef2f2; color: #dc2626; }
.btn-sm { padding: .28rem .65rem; border-radius: 6px; font-size: .75rem; font-family: var(--font); cursor: pointer; border: 1px solid; text-decoration: none; white-space: nowrap; }
.btn-deactivate { background: #fef2f2; border-color: #fecaca; color: #dc2626; }
.btn-deactivate:hover { background: #fee2e2; }
.btn-activate   { background: #f0fdf4; border-color: #bbf7d0; color: #15803d; }
.btn-activate:hover   { background: #dcfce7; }
.empty-state { text-align: center; padding: 3rem; color: var(--muted); }
.alert { padding: .75rem 1.25rem; border-radius: 8px; font-size: .875rem; margin-bottom: 1.25rem; border: 1px solid; }
.alert-success { background: #f0fdf4; border-color: #bbf7d0; color: #15803d; }
.alert-error   { background: #fef2f2; border-color: #fecaca; color: #dc2626; }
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
    <h1 class="topbar-title">Users</h1>
  </div>

  <div class="content">

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <form method="GET" action="/SRAS/public/admin/users.php">
      <div class="filter-bar">
        <div class="filter-group">
          <label>Search</label>
          <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Name, email, school ID...">
        </div>
        <div class="filter-group">
          <label>Role</label>
          <select name="role">
            <option value="">All roles</option>
            <?php foreach ($roles as $r): ?>
              <option value="<?= $r['id'] ?>" <?= $roleFilter == $r['id'] ? 'selected' : '' ?>><?= ucfirst($r['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn-filter">Search</button>
        <a href="/SRAS/public/admin/users.php" class="btn-reset">Reset</a>
      </div>
    </form>

    <div class="card">
      <div class="results-count"><?= count($users) ?> user<?= count($users) !== 1 ? 's' : '' ?> found</div>
      <?php if (empty($users)): ?>
        <div class="empty-state">No users found.</div>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>User</th>
              <th>School ID</th>
              <th>Role</th>
              <th>Status</th>
              <th>Last login</th>
              <th>Joined</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u):
              $initials = strtoupper(substr($u['first_name'], 0, 1) . substr($u['last_name'], 0, 1));
            ?>
            <tr>
              <td>
                <div class="user-cell">
                  <div class="avatar"><?= $initials ?></div>
                  <div>
                    <div style="font-weight:500"><?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) ?></div>
                    <div style="font-size:.78rem;color:var(--muted)"><?= htmlspecialchars($u['email']) ?></div>
                  </div>
                </div>
              </td>
              <td><?= htmlspecialchars($u['school_id'] ?? '—') ?></td>
              <td><span class="badge badge-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
              <td>
                <span class="badge <?= $u['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                  <?= $u['is_active'] ? 'Active' : 'Inactive' ?>
                </span>
              </td>
              <td style="color:var(--muted);font-size:.8rem">
                <?= $u['last_login_at'] ? date('M j, Y', strtotime($u['last_login_at'])) : 'Never' ?>
              </td>
              <td style="color:var(--muted);font-size:.8rem"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
              <td>
                <?php if ($u['id'] !== $user['id']): ?>
                  <?php if ($u['is_active']): ?>
                    <a href="?action=deactivate&id=<?= urlencode($u['id']) ?>"
                       class="btn-sm btn-deactivate"
                       onclick="return confirm('Deactivate this user?')">Deactivate</a>
                  <?php else: ?>
                    <a href="?action=activate&id=<?= urlencode($u['id']) ?>"
                       class="btn-sm btn-activate">Activate</a>
                  <?php endif; ?>
                <?php else: ?>
                  <span style="font-size:.78rem;color:var(--muted)">You</span>
                <?php endif; ?>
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
