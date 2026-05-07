
<?php

error_log('=== LOGIN PAGE HIT === method: ' . $_SERVER['REQUEST_METHOD']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log('POST data: ' . json_encode($_POST));
}

require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/middleware/auth.php';
require_once __DIR__ . '/../src/models/User.php';
require_once __DIR__ . '/../src/controllers/AuthController.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    AuthController::login();

}

Auth::redirectIfLoggedIn();

// Consume flash messages and form state
$flash  = $_SESSION['flash']  ?? null;  unset($_SESSION['flash']);
$errors = $_SESSION['form_errors'] ?? []; unset($_SESSION['form_errors']);
$old    = $_SESSION['form_old']    ?? []; unset($_SESSION['form_old']);
$csrf   = Auth::csrfToken();

$generalError = $errors['general'] ?? null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign In — SRAS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/auth.css">
</head>
<body>

<div class="auth-page">

  <!-- Left panel — branding -->
  <div class="auth-brand">
    <div class="brand-inner">
      <div class="brand-logo">
        <svg width="48" height="48" viewBox="0 0 48 48" fill="none">
          <rect width="48" height="48" rx="12" fill="white" fill-opacity="0.15"/>
          <path d="M12 36V20l12-8 12 8v16H28v-8h-8v8H12Z" fill="white" fill-opacity="0.9"/>
          <rect x="20" y="28" width="8" height="8" fill="white"/>
        </svg>
      </div>
      <h1 class="brand-name">SRAS</h1>
      <p class="brand-tagline">School Registrar<br>Appointment System</p>
      <div class="brand-features">
        <div class="brand-feature">
          <span class="feat-icon"></span>
          <span>Book appointments online</span>
        </div>
        <div class="brand-feature">
          <span class="feat-icon"></span>
          <span>Get real-time updates</span>
        </div>
        <div class="brand-feature">
          <span class="feat-icon"></span>
          <span>Track your documents</span>
        </div>
      </div>
    </div>
  </div>

  <!-- Right panel — form -->
  <div class="auth-form-panel">
    <div class="auth-form-inner">

      <div class="form-header">
        <h2>Welcome back</h2>
        <p>Sign in to manage your appointments</p>
      </div>

      <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>">
          <?= htmlspecialchars($flash['message']) ?>
        </div>
      <?php endif; ?>

      <?php if ($generalError): ?>
        <div class="alert alert-error">
          <?= htmlspecialchars($generalError) ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="/SRAS/public/login.php" novalidate>
        <input type="hidden" name="action" value="login">
        <input type="hidden" name="_csrf"  value="<?= $csrf ?>">

        <!-- Email -->
        <div class="field <?= isset($errors['email']) ? 'field--error' : '' ?>">
          <label for="email">Email address</label>
          <input
            type="email"
            id="email"
            name="email"
            value="<?= htmlspecialchars($old['email'] ?? '') ?>"
            placeholder="you@school.edu.ph"
            autocomplete="email"
            required
          >
          <?php if (isset($errors['email'])): ?>
            <span class="field-error"><?= htmlspecialchars($errors['email']) ?></span>
          <?php endif; ?>
        </div>

        <!-- Password -->
        <div class="field <?= isset($errors['password']) ? 'field--error' : '' ?>">
          <label for="password">
            Password
            <a href="forgot-password.php" class="forgot-link">Forgot password?</a>
          </label>
          <div class="input-wrap">
            <input
              type="password"
              id="password"
              name="password"
              placeholder="••••••••"
              autocomplete="current-password"
              required
            >
            <button type="button" class="toggle-pw" aria-label="Show password" onclick="togglePassword('password', this)">
              <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
          <?php if (isset($errors['password'])): ?>
            <span class="field-error"><?= htmlspecialchars($errors['password']) ?></span>
          <?php endif; ?>
        </div>

        <button type="submit" class="btn-primary">Sign in</button>

      </form>

      <p class="form-footer">
        Don't have an account?
        <a href="<?= BASE_URL ?>/register.php">Create one here</a>
      </p>

    </div>
  </div>

</div>

<script>
function togglePassword(id, btn) {
  const input = document.getElementById(id);
  const isText = input.type === 'text';
  input.type = isText ? 'password' : 'text';
  btn.style.opacity = isText ? '0.5' : '1';
}
</script>
</body>
</html>
