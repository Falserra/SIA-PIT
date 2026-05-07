<?php
require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/middleware/auth.php';
require_once __DIR__ . '/../src/models/User.php';
require_once __DIR__ . '/../src/controllers/AuthController.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'register') {
    AuthController::register();
}

Auth::redirectIfLoggedIn();

$flash  = $_SESSION['flash']       ?? null;  unset($_SESSION['flash']);
$errors = $_SESSION['form_errors'] ?? [];    unset($_SESSION['form_errors']);
$old    = $_SESSION['form_old']    ?? [];    unset($_SESSION['form_old']);
$csrf   = Auth::csrfToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Account — SRAS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/auth.css">
</head>
<body>

<div class="auth-page">

  <!-- Branding panel -->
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
          <span>Skip the long queue</span>
        </div>
        <div class="brand-feature">
          <span class="feat-icon"></span>
          <span>Choose your schedule</span>
        </div>
        <div class="brand-feature">
          <span class="feat-icon"></span>
          <span>Get instant confirmation</span>
        </div>
      </div>
    </div>
  </div>

  <!-- Form panel -->
  <div class="auth-form-panel">
    <div class="auth-form-inner">

      <div class="form-header">
        <h2>Create your account</h2>
        <p>Register to start booking appointments</p>
      </div>

      <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($errors['general']) ?></div>
      <?php endif; ?>

      <form method="POST" action="/SRAS/public/register.php" novalidate>
        <input type="hidden" name="action" value="register">
        <input type="hidden" name="_csrf"  value="<?= $csrf ?>">

        <!-- Name row -->
        <div class="field-row">
          <div class="field <?= isset($errors['first_name']) ? 'field--error' : '' ?>">
            <label for="first_name">First name *</label>
            <input type="text" id="first_name" name="first_name"
                   value="<?= htmlspecialchars($old['first_name'] ?? '') ?>"
                   placeholder="Juan" autocomplete="given-name" required>
            <?php if (isset($errors['first_name'])): ?>
              <span class="field-error"><?= htmlspecialchars($errors['first_name']) ?></span>
            <?php endif; ?>
          </div>

          <div class="field <?= isset($errors['last_name']) ? 'field--error' : '' ?>">
            <label for="last_name">Last name *</label>
            <input type="text" id="last_name" name="last_name"
                   value="<?= htmlspecialchars($old['last_name'] ?? '') ?>"
                   placeholder="dela Cruz" autocomplete="family-name" required>
            <?php if (isset($errors['last_name'])): ?>
              <span class="field-error"><?= htmlspecialchars($errors['last_name']) ?></span>
            <?php endif; ?>
          </div>
        </div>

        <!-- School ID + Phone row -->
        <div class="field-row">
          <div class="field <?= isset($errors['school_id']) ? 'field--error' : '' ?>">
            <label for="school_id">School ID</label>
            <input type="text" id="school_id" name="school_id"
                   value="<?= htmlspecialchars($old['school_id'] ?? '') ?>"
                   placeholder="2024-00001">
            <?php if (isset($errors['school_id'])): ?>
              <span class="field-error"><?= htmlspecialchars($errors['school_id']) ?></span>
            <?php endif; ?>
          </div>

          <div class="field">
            <label for="phone">Phone number</label>
            <input type="tel" id="phone" name="phone"
                   value="<?= htmlspecialchars($old['phone'] ?? '') ?>"
                   placeholder="09XX-XXX-XXXX" autocomplete="tel">
          </div>
        </div>

        <!-- Email -->
        <div class="field <?= isset($errors['email']) ? 'field--error' : '' ?>">
          <label for="email">Email address *</label>
          <input type="email" id="email" name="email"
                 value="<?= htmlspecialchars($old['email'] ?? '') ?>"
                 placeholder="you@school.edu.ph" autocomplete="email" required>
          <?php if (isset($errors['email'])): ?>
            <span class="field-error"><?= htmlspecialchars($errors['email']) ?></span>
          <?php endif; ?>
        </div>

        <!-- Password -->
        <div class="field <?= isset($errors['password']) ? 'field--error' : '' ?>">
          <label for="password">Password *</label>
          <div class="input-wrap">
            <input type="password" id="password" name="password"
                   placeholder="Min 8 chars, 1 uppercase, 1 number"
                   autocomplete="new-password" required
                   oninput="checkPasswordStrength(this.value)">
            <button type="button" class="toggle-pw" onclick="togglePassword('password', this)">
              <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
          <div class="pw-strength" id="pw-strength">
            <div class="pw-bar" id="pw-bar"></div>
          </div>
          <span class="pw-hint" id="pw-hint"></span>
          <?php if (isset($errors['password'])): ?>
            <span class="field-error"><?= htmlspecialchars($errors['password']) ?></span>
          <?php endif; ?>
        </div>

        <!-- Confirm Password -->
        <div class="field <?= isset($errors['confirm_password']) ? 'field--error' : '' ?>">
          <label for="confirm_password">Confirm password *</label>
          <div class="input-wrap">
            <input type="password" id="confirm_password" name="confirm_password"
                   placeholder="••••••••" autocomplete="new-password" required>
            <button type="button" class="toggle-pw" onclick="togglePassword('confirm_password', this)">
              <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
          <?php if (isset($errors['confirm_password'])): ?>
            <span class="field-error"><?= htmlspecialchars($errors['confirm_password']) ?></span>
          <?php endif; ?>
        </div>

        <button type="submit" class="btn-primary">Create account</button>

      </form>

      <p class="form-footer">
        Already have an account?
        <a href="<?= BASE_URL ?>/login.php">Sign in here</a>
      </p>

    </div>
  </div>

</div>

<script>
function togglePassword(id, btn) {
  const input = document.getElementById(id);
  input.type = input.type === 'text' ? 'password' : 'text';
  btn.style.opacity = input.type === 'text' ? '1' : '0.5';
}

function checkPasswordStrength(pw) {
  const bar  = document.getElementById('pw-bar');
  const hint = document.getElementById('pw-hint');
  let score  = 0;
  if (pw.length >= 8)             score++;
  if (/[A-Z]/.test(pw))          score++;
  if (/[0-9]/.test(pw))          score++;
  if (/[^A-Za-z0-9]/.test(pw))   score++;

  const levels = [
    { pct: '0%',   color: 'transparent', text: '' },
    { pct: '25%',  color: '#e11d48',     text: 'Weak' },
    { pct: '50%',  color: '#f59e0b',     text: 'Fair' },
    { pct: '75%',  color: '#3b82f6',     text: 'Good' },
    { pct: '100%', color: '#10b981',     text: 'Strong' },
  ];
  const level = levels[score];
  bar.style.width           = level.pct;
  bar.style.backgroundColor = level.color;
  hint.textContent          = level.text;
  hint.style.color          = level.color;
}
</script>
</body>
</html>
